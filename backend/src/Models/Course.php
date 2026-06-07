<?php
/**
 * 课程模型
 */

namespace App\Models;

class Course extends BaseModel
{
    protected string $table = 'courses';
    
    /**
     * 根据课程代码查找
     */
    public function findByCode(string $code): ?array
    {
        return $this->findBy('code', $code);
    }
    
    /**
     * 获取所有课程（用于下拉选择）
     */
    public function getAllForSelect(): array
    {
        $sql = "SELECT id, code, name, credits, semester FROM {$this->table} ORDER BY code";
        return $this->query($sql);
    }
    
    /**
     * 分页查询带搜索
     */
    public function search(int $page, int $pageSize, ?string $keyword = null, ?string $semester = null, ?string $courseType = null, ?string $sortBy = null, ?string $sortOrder = null): array
    {
        $where = ['1=1'];
        $params = [];
        
        if ($keyword) {
            $where[] = "(c.code LIKE ? OR c.name LIKE ?)";
            $params[] = "%{$keyword}%";
            $params[] = "%{$keyword}%";
        }
        
        if ($semester) {
            $where[] = "c.semester = ?";
            $params[] = $semester;
        }
        
        if ($courseType) {
            $where[] = "c.course_type = ?";
            $params[] = $courseType;
        }
        
        $whereStr = implode(' AND ', $where);
        $offset = ($page - 1) * $pageSize;
        
        $orderBy = 'c.code';
        $orderDirection = 'ASC';
        
        if ($sortBy === 'student_count') {
            $orderBy = 'student_count';
            $orderDirection = strtoupper($sortOrder ?? 'ASC');
        } elseif ($sortBy) {
            $orderBy = 'c.' . $sortBy;
            if ($sortOrder) {
                $orderDirection = strtoupper($sortOrder);
            }
        }
        
        // 获取数据（关联教师和报名人数）
        $sql = "SELECT c.*, u.real_name as teacher_name,
                (SELECT COUNT(DISTINCT student_id) FROM grades g WHERE g.course_id = c.id) as student_count
                FROM {$this->table} c
                LEFT JOIN users u ON c.teacher_id = u.id
                WHERE {$whereStr}
                ORDER BY {$orderBy} {$orderDirection}
                LIMIT {$pageSize} OFFSET {$offset}";
        $items = $this->query($sql, $params);
        
        // 获取总数
        $countSql = "SELECT COUNT(*) as count FROM {$this->table} c WHERE {$whereStr}";
        $countResult = $this->query($countSql, $params);
        $total = (int) $countResult[0]['count'];
        
        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'pageSize' => $pageSize
        ];
    }
    
    /**
     * 获取所有学期
     */
    public function getSemesters(): array
    {
        $sql = "SELECT DISTINCT semester FROM {$this->table} WHERE semester IS NOT NULL ORDER BY semester DESC";
        $result = $this->query($sql);
        return array_column($result, 'semester');
    }
    
    /**
     * 获取课程报名人数
     */
    public function getStudentCount(int $courseId): int
    {
        $sql = "SELECT COUNT(DISTINCT student_id) as count FROM grades WHERE course_id = ?";
        $result = $this->query($sql, [$courseId]);
        return (int) ($result[0]['count'] ?? 0);
    }
    
    /**
     * 批量获取课程报名人数
     */
    public function getStudentCounts(array $courseIds): array
    {
        if (empty($courseIds)) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($courseIds), '?'));
        $sql = "SELECT course_id, COUNT(DISTINCT student_id) as count 
                FROM grades 
                WHERE course_id IN ({$placeholders}) 
                GROUP BY course_id";
        $result = $this->query($sql, $courseIds);
        $counts = [];
        foreach ($result as $row) {
            $counts[$row['course_id']] = (int) $row['count'];
        }
        return $counts;
    }
}
