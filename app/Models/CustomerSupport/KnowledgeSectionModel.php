<?php

namespace App\Models\CustomerSupport;

use App\Services\CustomerSupport\BrandContext;

/**
 * Build 14 Knowledge Base section persistence.
 *
 * Owns cs_kb_sections. A section always belongs to one category, and a public
 * section can never make an internal category visible: every read path that
 * serves customers joins the category and requires BOTH rows to be Active and
 * PUBLIC.
 *
 * PHP 7.4.33 compatible.
 */
class KnowledgeSectionModel extends CustomerSupportBaseModel
{
    protected $table = 'cs_kb_sections';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;

    const STATUS_ACTIVE = 'Active';
    const STATUS_INACTIVE = 'Inactive';

    const VISIBILITY_PUBLIC = 'PUBLIC';
    const VISIBILITY_INTERNAL = 'INTERNAL';

    public function __construct()
    {
        parent::__construct();
    }

    public static function statuses()
    {
        return array(self::STATUS_ACTIVE, self::STATUS_INACTIVE);
    }

    public static function visibilities()
    {
        return array(self::VISIBILITY_PUBLIC, self::VISIBILITY_INTERNAL);
    }

    protected function brandId()
    {
        return (int) BrandContext::current()->getBrandId();
    }

    public function isReady()
    {
        return $this->db->tableExists('cs_kb_sections');
    }

    /**
     * Sections with their category name, optionally limited to one category.
     */
    public function listSections($categoryId = 0, $activeOnly = false, $publicOnly = false)
    {
        if (!$this->isReady()) {
            return array();
        }

        $builder = $this->db->table('cs_kb_sections s')
            ->select(
                's.*, c.name AS category_name, c.slug AS category_slug,'
                . ' c.status AS category_status, c.visibility AS category_visibility',
                false
            )
            ->join('cs_kb_categories c', 'c.id = s.category_id AND c.deleted_at IS NULL', 'left')
            ->where('s.deleted_at IS NULL', null, false)
            ->groupStart()
            ->where('s.workspace_id', $this->brandId())
            ->orWhere('s.workspace_id IS NULL', null, false)
            ->groupEnd();

        if ((int) $categoryId > 0) {
            $builder->where('s.category_id', (int) $categoryId);
        }

        if ($activeOnly) {
            $builder->where('s.status', self::STATUS_ACTIVE);
        }

        if ($publicOnly) {
            $builder->where('s.visibility', self::VISIBILITY_PUBLIC)
                ->where('s.status', self::STATUS_ACTIVE)
                ->where('c.status', self::STATUS_ACTIVE)
                ->where('c.visibility', self::VISIBILITY_PUBLIC);
        }

        return $builder
            ->orderBy('c.display_order', 'ASC')
            ->orderBy('c.name', 'ASC')
            ->orderBy('s.display_order', 'ASC')
            ->orderBy('s.name', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function getSection($sectionId)
    {
        $sectionId = (int) $sectionId;

        if ($sectionId <= 0 || !$this->isReady()) {
            return null;
        }

        $row = $this->db->table('cs_kb_sections s')
            ->select('s.*, c.name AS category_name, c.slug AS category_slug', false)
            ->join('cs_kb_categories c', 'c.id = s.category_id AND c.deleted_at IS NULL', 'left')
            ->where('s.id', $sectionId)
            ->where('s.deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    /**
     * Slug lookup for the Help Center. With $publicOnly the section AND its
     * category must both be Active and PUBLIC.
     */
    public function getSectionBySlug($slug, $publicOnly = false)
    {
        $slug = trim((string) $slug);

        if ($slug === '' || !$this->isReady()) {
            return null;
        }

        $builder = $this->db->table('cs_kb_sections s')
            ->select(
                's.*, c.name AS category_name, c.slug AS category_slug,'
                . ' c.status AS category_status, c.visibility AS category_visibility',
                false
            )
            ->join('cs_kb_categories c', 'c.id = s.category_id AND c.deleted_at IS NULL', 'left')
            ->where('s.slug', $slug)
            ->where('s.deleted_at IS NULL', null, false)
            ->groupStart()
            ->where('s.workspace_id', $this->brandId())
            ->orWhere('s.workspace_id IS NULL', null, false)
            ->groupEnd();

        if ($publicOnly) {
            $builder->where('s.status', self::STATUS_ACTIVE)
                ->where('s.visibility', self::VISIBILITY_PUBLIC)
                ->where('c.status', self::STATUS_ACTIVE)
                ->where('c.visibility', self::VISIBILITY_PUBLIC);
        }

        $row = $builder->get()->getRowArray();

        return $row ?: null;
    }

    public function slugExists($slug, $ignoreId = 0)
    {
        $slug = trim((string) $slug);

        if ($slug === '' || !$this->isReady()) {
            return false;
        }

        $builder = $this->db->table('cs_kb_sections')
            ->where('slug', $slug)
            ->groupStart()
            ->where('workspace_id', $this->brandId())
            ->orWhere('workspace_id IS NULL', null, false)
            ->groupEnd();

        if ((int) $ignoreId > 0) {
            $builder->where('id !=', (int) $ignoreId);
        }

        return $builder->countAllResults() > 0;
    }

    /**
     * Create or update a section.
     *
     * @param array $data category_id, name, slug, description, display_order,
     *                    status, visibility and optional id
     * @param string|null $actorId
     * @return int section id
     */
    public function saveSection(array $data, $actorId = null)
    {
        if (!$this->isReady()) {
            throw new \RuntimeException(
                'Build 14 Knowledge Base tables are not installed.'
            );
        }

        $sectionId = isset($data['id']) ? (int) $data['id'] : 0;
        $categoryId = isset($data['category_id']) ? (int) $data['category_id'] : 0;
        $name = trim((string) (isset($data['name']) ? $data['name'] : ''));

        if ($categoryId <= 0) {
            throw new \InvalidArgumentException('A category is required for a section.');
        }

        if ($name === '') {
            throw new \InvalidArgumentException('Section name is required.');
        }

        $slug = trim((string) (isset($data['slug']) ? $data['slug'] : ''));

        if ($slug === '') {
            throw new \InvalidArgumentException('Section slug could not be generated.');
        }

        $now = date('Y-m-d H:i:s');

        $payload = array(
            'category_id' => $categoryId,
            'name' => $name,
            'slug' => $slug,
            'description' => isset($data['description']) && trim((string) $data['description']) !== ''
                ? trim((string) $data['description'])
                : null,
            'display_order' => isset($data['display_order'])
                ? max(0, (int) $data['display_order'])
                : 100,
            'status' => in_array(
                isset($data['status']) ? (string) $data['status'] : '',
                self::statuses(),
                true
            )
                ? (string) $data['status']
                : self::STATUS_ACTIVE,
            'visibility' => in_array(
                isset($data['visibility']) ? (string) $data['visibility'] : '',
                self::visibilities(),
                true
            )
                ? (string) $data['visibility']
                : self::VISIBILITY_PUBLIC,
            'updated_by_id' => $actorId !== null ? (string) $actorId : null,
            'updated_at' => $now
        );

        if ($sectionId > 0) {
            if (!$this->getSection($sectionId)) {
                throw new \RuntimeException('Knowledge Base section was not found.');
            }

            $this->db->table('cs_kb_sections')
                ->where('id', $sectionId)
                ->update($payload);

            return $sectionId;
        }

        $payload['workspace_id'] = $this->requireWorkspaceId();
        $payload['created_by_id'] = $actorId !== null ? (string) $actorId : null;
        $payload['created_at'] = $now;

        $this->db->table('cs_kb_sections')->insert($payload);

        return (int) $this->db->insertID();
    }

    public function setStatus($sectionId, $status, $actorId = null)
    {
        $sectionId = (int) $sectionId;

        if ($sectionId <= 0 || !$this->isReady()) {
            return false;
        }

        if (!in_array((string) $status, self::statuses(), true)) {
            throw new \InvalidArgumentException('Unsupported section status.');
        }

        return (bool) $this->db->table('cs_kb_sections')
            ->where('id', $sectionId)
            ->where('deleted_at IS NULL', null, false)
            ->update(
                array(
                    'status' => (string) $status,
                    'updated_by_id' => $actorId !== null ? (string) $actorId : null,
                    'updated_at' => date('Y-m-d H:i:s')
                )
            );
    }

    /**
     * Article counts per section for the management screen.
     *
     * @return array section_id => array(total, published)
     */
    public function articleCounts()
    {
        if (!$this->isReady() || !$this->db->tableExists('cs_kb_articles')) {
            return array();
        }

        $rows = $this->db->table('cs_kb_articles')
            ->select(
                'section_id,'
                . ' COUNT(*) AS total_count,'
                . " SUM(CASE WHEN status = 'PUBLISHED' THEN 1 ELSE 0 END) AS published_count",
                false
            )
            ->where('deleted_at IS NULL', null, false)
            ->where('section_id IS NOT NULL', null, false)
            ->where('workspace_id', $this->brandId())
            ->groupBy('section_id')
            ->get()
            ->getResultArray();

        $counts = array();

        foreach ($rows as $row) {
            $counts[(int) $row['section_id']] = array(
                'total' => (int) $row['total_count'],
                'published' => (int) $row['published_count']
            );
        }

        return $counts;
    }

    /**
     * Help Center: sections of one category that contain published public
     * articles, with the count.
     */
    public function listPublicSectionsForCategory($categoryId)
    {
        $categoryId = (int) $categoryId;

        if ($categoryId <= 0 || !$this->isReady() || !$this->db->tableExists('cs_kb_articles')) {
            return array();
        }

        return $this->db->table('cs_kb_sections s')
            ->select(
                's.id, s.name, s.slug, s.description, s.display_order,'
                . ' COUNT(a.id) AS article_count',
                false
            )
            ->join(
                'cs_kb_articles a',
                'a.section_id = s.id'
                . ' AND a.deleted_at IS NULL'
                . " AND a.status = 'PUBLISHED'"
                . " AND a.visibility = 'PUBLIC'",
                'inner'
            )
            ->where('s.category_id', $categoryId)
            ->where('s.deleted_at IS NULL', null, false)
            ->where('s.status', self::STATUS_ACTIVE)
            ->where('s.visibility', self::VISIBILITY_PUBLIC)
            ->groupBy('s.id')
            ->orderBy('s.display_order', 'ASC')
            ->orderBy('s.name', 'ASC')
            ->get()
            ->getResultArray();
    }
}
