<?php

namespace App\Models\CustomerSupport;

use App\Services\CustomerSupport\BrandContext;

/**
 * Build 14 Knowledge Base category persistence.
 *
 * Owns cs_kb_categories only. Categories are the top level of the
 * Category > Section > Article tree and are never hard deleted: disabling a
 * category keeps its articles addressable and never orphans them.
 *
 * PHP 7.4.33 compatible.
 */
class KnowledgeCategoryModel extends CustomerSupportBaseModel
{
    protected $table = 'cs_kb_categories';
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
        return $this->db->tableExists('cs_kb_categories');
    }

    /**
     * Brand categories plus global (brand_id IS NULL) categories.
     *
     * @param bool $activeOnly
     * @param bool $publicOnly customer Help Center scope
     * @return array
     */
    public function listCategories($activeOnly = false, $publicOnly = false)
    {
        if (!$this->isReady()) {
            return array();
        }

        $builder = $this->db->table('cs_kb_categories')
            ->where('deleted_at IS NULL', null, false)
            ->groupStart()
            ->where('workspace_id', $this->brandId())
            ->orWhere('workspace_id IS NULL', null, false)
            ->groupEnd();

        if ($activeOnly) {
            $builder->where('status', self::STATUS_ACTIVE);
        }

        if ($publicOnly) {
            $builder->where('visibility', self::VISIBILITY_PUBLIC);
        }

        return $builder
            ->orderBy('display_order', 'ASC')
            ->orderBy('name', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function getCategory($categoryId)
    {
        $categoryId = (int) $categoryId;

        if ($categoryId <= 0 || !$this->isReady()) {
            return null;
        }

        $row = $this->db->table('cs_kb_categories')
            ->where('id', $categoryId)
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    /**
     * Slug lookup. $publicOnly is what protects the Help Center: a customer
     * asking for an internal or disabled category slug gets nothing back.
     */
    public function getCategoryBySlug($slug, $publicOnly = false)
    {
        $slug = trim((string) $slug);

        if ($slug === '' || !$this->isReady()) {
            return null;
        }

        $builder = $this->db->table('cs_kb_categories')
            ->where('slug', $slug)
            ->where('deleted_at IS NULL', null, false)
            ->groupStart()
            ->where('workspace_id', $this->brandId())
            ->orWhere('workspace_id IS NULL', null, false)
            ->groupEnd();

        if ($publicOnly) {
            $builder->where('status', self::STATUS_ACTIVE)
                ->where('visibility', self::VISIBILITY_PUBLIC);
        }

        $row = $builder->get()->getRowArray();

        return $row ?: null;
    }

    /**
     * True when the slug is already used by another category in this brand.
     * Soft-deleted rows are included on purpose: their slug stays reserved so
     * a restored category can never collide with a newer one.
     */
    public function slugExists($slug, $ignoreId = 0)
    {
        $slug = trim((string) $slug);

        if ($slug === '' || !$this->isReady()) {
            return false;
        }

        $builder = $this->db->table('cs_kb_categories')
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
     * Create or update a category.
     *
     * @param array $data name, slug, description, icon, display_order,
     *                    status, visibility and optional id
     * @param string|null $actorId E-Factor user id
     * @return int category id
     */
    public function saveCategory(array $data, $actorId = null)
    {
        if (!$this->isReady()) {
            throw new \RuntimeException(
                'Build 14 Knowledge Base tables are not installed.'
            );
        }

        $categoryId = isset($data['id']) ? (int) $data['id'] : 0;
        $name = trim((string) (isset($data['name']) ? $data['name'] : ''));

        if ($name === '') {
            throw new \InvalidArgumentException('Category name is required.');
        }

        $slug = trim((string) (isset($data['slug']) ? $data['slug'] : ''));

        if ($slug === '') {
            throw new \InvalidArgumentException('Category slug could not be generated.');
        }

        $now = date('Y-m-d H:i:s');

        $payload = array(
            'name' => $name,
            'slug' => $slug,
            'description' => isset($data['description']) && trim((string) $data['description']) !== ''
                ? trim((string) $data['description'])
                : null,
            'icon' => isset($data['icon']) && trim((string) $data['icon']) !== ''
                ? substr(trim((string) $data['icon']), 0, 50)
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

        if ($categoryId > 0) {
            $existing = $this->getCategory($categoryId);

            if (!$existing) {
                throw new \RuntimeException('Knowledge Base category was not found.');
            }

            $this->db->table('cs_kb_categories')
                ->where('id', $categoryId)
                ->update($payload);

            return $categoryId;
        }

        $payload['workspace_id'] = $this->requireWorkspaceId();
        $payload['created_by_id'] = $actorId !== null ? (string) $actorId : null;
        $payload['created_at'] = $now;

        $this->db->table('cs_kb_categories')->insert($payload);

        return (int) $this->db->insertID();
    }

    /**
     * Enable or disable a category. Disabling is the safe alternative to
     * deleting: articles keep their category_id and stay editable internally.
     */
    public function setStatus($categoryId, $status, $actorId = null)
    {
        $categoryId = (int) $categoryId;

        if ($categoryId <= 0 || !$this->isReady()) {
            return false;
        }

        if (!in_array((string) $status, self::statuses(), true)) {
            throw new \InvalidArgumentException('Unsupported category status.');
        }

        return (bool) $this->db->table('cs_kb_categories')
            ->where('id', $categoryId)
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
     * Article counts per category for the management screen.
     *
     * @return array category_id => array(total, published, internal)
     */
    public function articleCounts()
    {
        if (!$this->isReady() || !$this->db->tableExists('cs_kb_articles')) {
            return array();
        }

        $rows = $this->db->table('cs_kb_articles')
            ->select(
                'category_id,'
                . ' COUNT(*) AS total_count,'
                . " SUM(CASE WHEN status = 'PUBLISHED' THEN 1 ELSE 0 END) AS published_count,"
                . " SUM(CASE WHEN visibility = 'INTERNAL' THEN 1 ELSE 0 END) AS internal_count",
                false
            )
            ->where('deleted_at IS NULL', null, false)
            ->where('workspace_id', $this->brandId())
            ->groupBy('category_id')
            ->get()
            ->getResultArray();

        $counts = array();

        foreach ($rows as $row) {
            $counts[(int) $row['category_id']] = array(
                'total' => (int) $row['total_count'],
                'published' => (int) $row['published_count'],
                'internal' => (int) $row['internal_count']
            );
        }

        return $counts;
    }

    /**
     * Help Center browse list: only categories that actually contain at least
     * one published public article, with that count.
     */
    public function listPublicCategoriesWithCounts()
    {
        if (!$this->isReady() || !$this->db->tableExists('cs_kb_articles')) {
            return array();
        }

        return $this->db->table('cs_kb_categories c')
            ->select(
                'c.id, c.name, c.slug, c.description, c.icon, c.display_order,'
                . ' COUNT(a.id) AS article_count',
                false
            )
            ->join(
                'cs_kb_articles a',
                "a.category_id = c.id"
                . " AND a.deleted_at IS NULL"
                . " AND a.status = 'PUBLISHED'"
                . " AND a.visibility = 'PUBLIC'",
                'inner'
            )
            ->where('c.deleted_at IS NULL', null, false)
            ->where('c.status', self::STATUS_ACTIVE)
            ->where('c.visibility', self::VISIBILITY_PUBLIC)
            ->groupStart()
            ->where('c.workspace_id', $this->brandId())
            ->orWhere('c.workspace_id IS NULL', null, false)
            ->groupEnd()
            ->groupBy('c.id')
            ->orderBy('c.display_order', 'ASC')
            ->orderBy('c.name', 'ASC')
            ->get()
            ->getResultArray();
    }
}
