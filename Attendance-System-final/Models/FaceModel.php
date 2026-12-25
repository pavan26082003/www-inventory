<?php
require_once dirname(__DIR__) . '/config/database.php';

class FaceModel {
    private $conn;
    private $matchThreshold = 97;          // Similarity % needed to verify a face
    private $duplicateThreshold = 97;      // Similarity % that means "same face already registered"

    public function __construct() {
        $this->conn = getDBConnection();
    }

    public function registerUser($name, $email, $descriptor, $imageData, $confidence) {
        if (empty($name) || empty($email) || empty($descriptor)) {
            return ['success' => false, 'message' => 'Missing required fields'];
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Invalid email format'];
        }
        if (count($descriptor) !== 128) {
            return ['success' => false, 'message' => 'Invalid face descriptor'];
        }

        try {
            $this->conn->begin_transaction();

            // ---------- CHECK 1: Email already registered ----------
            $stmt = $this->conn->prepare("SELECT id, name FROM users WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $this->conn->rollback();
                return [
                    'success' => false,
                    'message' => 'Email already exists. This email is already registered to ' . $row['name'],
                    'existing_user' => $row['name'],
                    'reason' => 'duplicate_email'
                ];
            }
            $stmt->close();

            // ---------- CHECK 2: Face already registered ----------
            // Compare the new descriptor against every existing stored descriptor.
            // Uses the same cosine similarity logic as verifyFace() for consistency.
            $dupCheckQuery = "SELECT u.id, u.name, u.email, fd.descriptor
                              FROM users u
                              JOIN face_data fd ON u.id = fd.user_id
                              WHERE fd.is_primary = 1";
            $dupResult = $this->conn->query($dupCheckQuery);

            if ($dupResult && $dupResult->num_rows > 0) {
                // Precompute new descriptor norm
                $newNorm = 0.0;
                foreach ($descriptor as $v) {
                    $newNorm += $v * $v;
                }
                $newNorm = sqrt($newNorm);

                while ($row = $dupResult->fetch_assoc()) {
                    $storedDescriptor = json_decode($row['descriptor'], true);
                    if (!is_array($storedDescriptor) || count($storedDescriptor) !== 128) continue;

                    $dot = 0.0;
                    $norm2 = 0.0;
                    for ($i = 0; $i < 128; $i++) {
                        $dot += $descriptor[$i] * $storedDescriptor[$i];
                        $norm2 += $storedDescriptor[$i] * $storedDescriptor[$i];
                    }
                    $norm2 = sqrt($norm2);

                    if ($newNorm > 0 && $norm2 > 0) {
                        $cosine = $dot / ($newNorm * $norm2);
                        // Clamp to avoid floating-point drift
                        $cosine = max(-1.0, min(1.0, $cosine));
                        $similarity = round(($cosine + 1) / 2 * 100, 2);

                        if ($similarity >= $this->duplicateThreshold) {
                            $this->conn->rollback();
                            return [
                                'success' => false,
                                'message' => 'Face already exists. This face is already registered to ' . $row['name'],
                                'existing_user' => $row['name'],
                                'existing_email' => $row['email'],
                                'reason' => 'duplicate_face',
                                'similarity' => $similarity
                            ];
                        }
                    }
                }
            }

            // ---------- INSERT NEW USER ----------
            $stmt = $this->conn->prepare("INSERT INTO users (name, email) VALUES (?, ?)");
            $stmt->bind_param("ss", $name, $email);
            $stmt->execute();
            $userId = $this->conn->insert_id;
            $stmt->close();

            $descriptorJson = json_encode($descriptor);
            if ($imageData && !empty($imageData)) {
                $stmt = $this->conn->prepare("INSERT INTO face_data (user_id, descriptor, image_data, face_confidence, is_primary) VALUES (?, ?, ?, ?, 1)");
                $stmt->bind_param("issd", $userId, $descriptorJson, $imageData, $confidence);
            } else {
                $stmt = $this->conn->prepare("INSERT INTO face_data (user_id, descriptor, face_confidence, is_primary) VALUES (?, ?, ?, 1)");
                $stmt->bind_param("isd", $userId, $descriptorJson, $confidence);
            }
            $stmt->execute();
            $stmt->close();

            $this->conn->commit();
            return ['success' => true, 'user_id' => $userId, 'message' => 'User registered successfully'];
        } catch (Exception $e) {
            $this->conn->rollback();
            return ['success' => false, 'message' => 'Registration failed: ' . $e->getMessage()];
        }
    }

    public function verifyFace($descriptor) {
        if (count($descriptor) !== 128) {
            return ['success' => false, 'message' => 'Invalid face descriptor'];
        }
        try {
            $query = "SELECT u.id, u.name, u.email, fd.descriptor
                      FROM users u
                      JOIN face_data fd ON u.id = fd.user_id
                      WHERE fd.is_primary = 1
                      ORDER BY u.id";
            $result = $this->conn->query($query);

            if ($result->num_rows === 0) {
                return [
                    'success' => true, 'verified' => false, 'message' => 'No registered users',
                    'best_match' => null, 'best_similarity' => 0, 'all_results' => [],
                    'threshold' => $this->matchThreshold
                ];
            }

            $bestMatch = null;
            $bestSimilarity = 0;
            $allResults = [];

            while ($row = $result->fetch_assoc()) {
                $storedDescriptor = json_decode($row['descriptor'], true);
                if ($storedDescriptor === null || count($storedDescriptor) !== 128) continue;

                $dotProduct = 0;
                $norm1 = 0;
                $norm2 = 0;
                for ($i = 0; $i < count($descriptor); $i++) {
                    $dotProduct += $descriptor[$i] * $storedDescriptor[$i];
                    $norm1 += $descriptor[$i] * $descriptor[$i];
                    $norm2 += $storedDescriptor[$i] * $storedDescriptor[$i];
                }
                $norm1 = sqrt($norm1);
                $norm2 = sqrt($norm2);

                if ($norm1 > 0 && $norm2 > 0) {
                    $cosine = $dotProduct / ($norm1 * $norm2);
                    $cosine = max(-1.0, min(1.0, $cosine));
                    $percentage = round(max(0, ($cosine + 1) / 2 * 100), 2);

                    $r = [
                        'user_id' => $row['id'],
                        'name' => $row['name'],
                        'email' => $row['email'],
                        'similarity' => $percentage
                    ];
                    $allResults[] = $r;
                    if ($percentage > $bestSimilarity) {
                        $bestSimilarity = $percentage;
                        $bestMatch = $r;
                    }
                }
            }

            usort($allResults, fn($a, $b) => $b['similarity'] <=> $a['similarity']);
            $isVerified = $bestSimilarity >= $this->matchThreshold;

            if ($bestMatch) {
                try {
                    $stmt = $this->conn->prepare("INSERT INTO comparison_logs (user_id, match_percentage, is_match) VALUES (?, ?, ?)");
                    if ($stmt) {
                        $m = $isVerified ? 1 : 0;
                        $stmt->bind_param("idi", $bestMatch['user_id'], $bestSimilarity, $m);
                        $stmt->execute();
                        $stmt->close();
                    }
                } catch (Exception $e) { }
            }

            return [
                'success' => true,
                'verified' => $isVerified,
                'best_match' => $bestMatch,
                'best_similarity' => $bestSimilarity,
                'all_results' => $allResults,
                'threshold' => $this->matchThreshold,
                'message' => $isVerified ? 'Match found' : 'No match found'
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Verification failed: ' . $e->getMessage(),
                'verified' => false,
                'best_match' => null,
                'best_similarity' => 0,
                'all_results' => [],
                'threshold' => $this->matchThreshold
            ];
        }
    }

    public function getUsers() {
        $result = $this->conn->query("SELECT id, name, created_at FROM users ORDER BY created_at DESC");
        $users = [];
        while ($row = $result->fetch_assoc()) $users[] = $row;
        return $users;
    }
}
?>