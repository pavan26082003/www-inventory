<?php
namespace App\Models\HRMS\RecruitmentV2;

/** Fail explicitly on persistence errors; never present a failed query as an empty queue. */
trait RecruitmentPersistence
{
    private function recruitmentStatement(string $sql, array $params = array()): \mysqli_stmt
    {
        $statement = $this->db->prepare($sql);
        if (!$statement) { throw new \RuntimeException('Recruitment query could not be prepared: ' . $this->db->error); }
        if ($params) {
            $values = array_values($params);
            $bindings = array(str_repeat('s', count($values)));
            foreach ($values as $key => $value) { $bindings[] = &$values[$key]; }
            if (!call_user_func_array(array($statement, 'bind_param'), $bindings)) {
                $statement->close();
                throw new \RuntimeException('Recruitment query parameters could not be bound.');
            }
        }
        if (!$statement->execute()) {
            $error = $statement->error;
            $statement->close();
            throw new \RuntimeException('Recruitment query failed: ' . $error);
        }
        return $statement;
    }

    protected function fetchAll(string $sql, array $params = array()): array
    {
        $statement = $this->recruitmentStatement($sql, $params);
        try {
            // bind_result also supports production hosts without mysqlnd.
            $metadata = $statement->result_metadata();
            if (!$metadata) { return array(); }
            $row = array(); $bindings = array();
            foreach ($metadata->fetch_fields() as $field) { $row[$field->name] = null; $bindings[] = &$row[$field->name]; }
            call_user_func_array(array($statement, 'bind_result'), $bindings);
            $rows = array();
            while ($statement->fetch()) {
                $copy = array();
                foreach ($row as $key => $value) { $copy[$key] = $value; }
                $rows[] = $copy;
            }
            if ($statement->errno) { throw new \RuntimeException('Recruitment results could not be read.'); }
            return $rows;
        } finally { $statement->close(); }
    }

    protected function fetchOne(string $sql, array $params = array()): array
    {
        $rows = $this->fetchAll($sql, $params);
        return $rows[0] ?? array();
    }

    private function recruitmentIdentifier(string $value): string
    {
        if (!preg_match('/^[a-z][a-z0-9_]*$/i', $value)) { throw new \InvalidArgumentException('Invalid persistence identifier.'); }
        return '`' . $value . '`';
    }

    protected function insertRow(string $table, array $data): int
    {
        if (!$data) { throw new \InvalidArgumentException('No values supplied.'); }
        $columns = array_map(array($this, 'recruitmentIdentifier'), array_keys($data));
        $statement = $this->recruitmentStatement('INSERT INTO ' . $this->recruitmentIdentifier($table) . ' (' . implode(',', $columns) . ') VALUES (' . implode(',', array_fill(0, count($data), '?')) . ')', array_values($data));
        $id = (int) $statement->insert_id;
        $statement->close();
        return $id;
    }

    protected function updateRows(string $table, array $data, array $where): bool
    {
        if (!$where || !$data) { throw new \InvalidArgumentException('Update must have an explicit target and values.'); }
        $sets = array(); $filters = array();
        foreach ($data as $key => $value) { $sets[] = $this->recruitmentIdentifier($key) . '=?'; }
        foreach ($where as $key => $value) { $filters[] = $this->recruitmentIdentifier($key) . ' <=> ?'; }
        $statement = $this->recruitmentStatement('UPDATE ' . $this->recruitmentIdentifier($table) . ' SET ' . implode(',', $sets) . ' WHERE ' . implode(' AND ', $filters), array_merge(array_values($data), array_values($where)));
        $statement->close();
        return true;
    }
}
