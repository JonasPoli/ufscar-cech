<?php

namespace App\Repository;

use App\Entity\ProductionItem;
use App\Entity\Researcher;
use App\Support\CechDepartments;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Researcher>
 *
 * Repository for Researcher entities providing advanced search, pagination,
 * and statistical aggregations for faculty and departments.
 */
class ResearcherRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Researcher::class);
    }

    /**
     * Todas as grafias gravadas que valem pelo departamento informado (código, sigla, siglas antigas e nomes), pelo
     * cadastro oficial ({@see CechDepartments}); fora do cadastro, só o próprio valor.
     */
    public static function getDepartmentFilterValues(string $department): array
    {
        return CechDepartments::filterValues($department);
    }

    /**
     * Searches researchers by full name, citation names, Lattes ID, ORCID, or department.
     *
     * @param string|null $query Search term for name, citation names, Lattes ID, or ORCID
     * @param string|null $department Filter by department name or code
     * @param int $page Current page (1-indexed)
     * @param int $limit Items per page
     * @return Researcher[] List of matching Researcher entities
     */
    public function searchResearchers(?string $query = null, ?string $department = null, int $page = 1, int $limit = 20): array
    {
        $qb = $this->createQueryBuilder('r')
            ->orderBy('r.fullName', 'ASC');

        if ($query !== null && $query !== '') {
            $qb->andWhere('r.fullName LIKE :query OR r.citationNames LIKE :query OR r.idLattes LIKE :query OR r.orcid LIKE :query')
               ->setParameter('query', '%' . $query . '%');
        }

        if ($department !== null && $department !== '' && $department !== 'all') {
            $depts = self::getDepartmentFilterValues($department);
            $qb->andWhere('r.department IN (:depts) OR r.departmentCode IN (:depts)')
               ->setParameter('depts', $depts);
        }

        $qb->setFirstResult(($page - 1) * $limit)
           ->setMaxResults($limit);

        return $qb->getQuery()->getResult();
    }

    /**
     * Counts the total number of matching researchers for search filters.
     */
    public function countSearchResearchers(?string $query = null, ?string $department = null): int
    {
        $qb = $this->createQueryBuilder('r')
            ->select('COUNT(r.id)');

        if ($query !== null && $query !== '') {
            $qb->andWhere('r.fullName LIKE :query OR r.citationNames LIKE :query OR r.idLattes LIKE :query OR r.orcid LIKE :query')
               ->setParameter('query', '%' . $query . '%');
        }

        if ($department !== null && $department !== '' && $department !== 'all') {
            $depts = self::getDepartmentFilterValues($department);
            $qb->andWhere('r.department IN (:depts) OR r.departmentCode IN (:depts)')
               ->setParameter('depts', $depts);
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    /**
     * Efficiently retrieves all researchers with their pre-aggregated production and orientation counts.
     * Uses getArrayResult() to avoid hydrating 100,000+ objects into Doctrine UnitOfWork.
     *
     * @return array<int, array{id: int, idLattes: string, fullName: string, slug: string, orcid: ?string, department: ?string, departmentCode: ?string, photoUrl: ?string, totalProductions: int, totalOrientations: int}>
     */
    public function findResearchersWithCounts(?string $department = null): array
    {
        return $this->searchResearchersWithCounts(null, $department, 1, 10000);
    }

    /**
     * Efficiently retrieves researchers with counts, query filtering and pagination.
     */
    public function searchResearchersWithCounts(?string $query = null, ?string $department = null, int $page = 1, int $limit = 20): array
    {
        $qb = $this->createQueryBuilder('r')
            ->select('r.id', 'r.idLattes', 'r.fullName', 'r.slug', 'r.orcid', 'r.department', 'r.departmentCode', 'r.photoUrl', 'r.admissionYear', 'r.leaveYear', 'r.status')
            ->addSelect('COUNT(DISTINCT p.id) AS totalProductions')
            ->addSelect('COUNT(DISTINCT o.id) AS totalOrientations')
            ->leftJoin('r.productions', 'p')
            ->leftJoin('r.orientations', 'o')
            ->groupBy('r.id')
            ->orderBy('r.fullName', 'ASC');

        if ($query !== null && $query !== '') {
            $qb->andWhere('r.fullName LIKE :query OR r.citationNames LIKE :query OR r.idLattes LIKE :query OR r.orcid LIKE :query')
               ->setParameter('query', '%' . $query . '%');
        }

        if ($department !== null && $department !== '' && $department !== 'all') {
            $depts = self::getDepartmentFilterValues($department);
            $qb->andWhere('r.department IN (:depts) OR r.departmentCode IN (:depts)')
               ->setParameter('depts', $depts);
        }

        $qb->setFirstResult(($page - 1) * $limit)
           ->setMaxResults($limit);

        return $qb->getQuery()->getArrayResult();
    }

    /**
     * Retrieves top departments ordered by number of researchers.
     *
     * @param int $limit Max departments to return
     * @return array Array of associative rows with department, departmentCode, totalFaculty, totalProductions
     */
    public function findTopDepartments(int $limit = 8): array
    {
        $conn = $this->getEntityManager()->getConnection();
        $sql = "
            SELECT 
                COALESCE(NULLIF(r.department_code, ''), r.department, 'Outros') AS departmentCode,
                r.department,
                COUNT(DISTINCT r.id) AS totalFaculty,
                COUNT(p.id) AS totalProductions
            FROM researchers r
            LEFT JOIN production_items p ON p.researcher_id = r.id
            WHERE r.status = 1 AND ((r.department IS NOT NULL AND r.department != '') OR (r.department_code IS NOT NULL AND r.department_code != ''))
            GROUP BY departmentCode, r.department";

        $rows = $conn->fetchAllAssociative($sql);
        $aggregated = [];
        foreach ($rows as $r) {
            $code = trim((string)($r['departmentCode'] ?? ''));
            $code = CechDepartments::canonicalCode($code) ?? $code;
            if ($code === '') {
                $code = 'Outros';
            }

            $rawName = trim((string)($r['department'] ?? ''));
            $cleanName = CechDepartments::name($code) ?? $rawName;

            if (!isset($aggregated[$code])) {
                $aggregated[$code] = [
                    'departmentCode' => $code,
                    'department' => $cleanName,
                    'totalFaculty' => 0,
                    'totalProductions' => 0,
                ];
            }
            $aggregated[$code]['totalFaculty'] += (int)$r['totalFaculty'];
            $aggregated[$code]['totalProductions'] += (int)$r['totalProductions'];
        }

        usort($aggregated, function($a, $b) {
            if ($a['totalFaculty'] !== $b['totalFaculty']) {
                return $b['totalFaculty'] <=> $a['totalFaculty'];
            }
            return $b['totalProductions'] <=> $a['totalProductions'];
        });

        return array_slice(array_values($aggregated), 0, $limit);
    }

    /**
     * Finds featured researchers (most productive).
     *
     * @param int $limit Number of researchers
     * @return Researcher[]
     */
    public function findFeaturedResearchers(int $limit = 8): array
    {
        // Duas contagens por docente numa passada só. A versão anterior juntava `productions` duas vezes
        // (A1 × todas as produções de cada docente: ~800 mil linhas intermediárias) e hidratava todos os docentes.
        $counts = $this->getEntityManager()->getConnection()->fetchAllAssociative(
            'SELECT researcher_id, SUM(item_type = :artigoType AND qualis = :qualisA1) AS a1_count, COUNT(*) AS total
               FROM production_items
              GROUP BY researcher_id
              ORDER BY a1_count DESC, total DESC, researcher_id ASC
              LIMIT ' . max(1, $limit),
            ['artigoType' => ProductionItem::TYPE_ARTIGO, 'qualisA1' => 'A1']
        );
        if ($counts === []) {
            return $this->findBy([], ['id' => 'ASC'], $limit);
        }

        $a1ById = [];
        foreach ($counts as $row) {
            $a1ById[(int)$row['researcher_id']] = (int)$row['a1_count'];
        }

        $byId = [];
        foreach ($this->findBy(['id' => array_keys($a1ById)]) as $researcher) {
            $byId[(int)$researcher->getId()] = $researcher;
        }

        $featured = [];
        foreach ($a1ById as $id => $a1Count) {
            if (isset($byId[$id])) {
                $byId[$id]->a1Count = $a1Count;
                $featured[] = $byId[$id];
            }
        }

        return $featured;
    }

    /**
     * Finds researchers by department code or name.
     *
     * @param string $codeOrName Department code (e.g. 'LE') or full name
     * @return Researcher[]
     */
    public function findByDepartmentCodeOrName(string $codeOrName): array
    {
        $depts = self::getDepartmentFilterValues($codeOrName);

        return $this->createQueryBuilder('r')
            ->where('r.departmentCode IN (:depts) OR r.department IN (:depts)')
            ->setParameter('depts', $depts)
            ->orderBy('r.fullName', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Returns a list of all distinct departments normalized and cleaned.
     *
     * @return array Array with code, name, and facultyCount
     */
    public function findAllDistinctDepartments(): array
    {
        $rows = $this->createQueryBuilder('r')
            ->select('r.departmentCode as code, r.department as name, COUNT(r.id) as facultyCount')
            ->where('r.status = 1 AND ((r.department IS NOT NULL AND r.department != \'\') OR (r.departmentCode IS NOT NULL AND r.departmentCode != \'\'))')
            ->groupBy('r.departmentCode, r.department')
            ->getQuery()
            ->getResult();

        $aggregated = [];
        foreach ($rows as $r) {
            $code = trim((string)($r['code'] ?? ''));
            $code = CechDepartments::canonicalCode($code) ?? $code;
            if ($code === '') {
                $code = 'Outros';
            }

            $rawName = trim((string)($r['name'] ?? ''));
            $cleanName = CechDepartments::name($code) ?? $rawName;

            if (!isset($aggregated[$code])) {
                $aggregated[$code] = [
                    'code' => $code,
                    'name' => $cleanName,
                    'facultyCount' => 0,
                ];
            }
            $aggregated[$code]['facultyCount'] += (int)$r['facultyCount'];
        }

        usort($aggregated, fn($a, $b) => strcoll($a['name'], $b['name']));

        return array_values($aggregated);
    }

    /**
     * Efficiently loads a Researcher with productions, production authors, matched researchers and author identities to eliminate N+1 queries and lazy proxy overhead.
     */
    public function findWithAllDetails(string|int $slugOrId, bool $withAuthors = true): ?Researcher
    {
        $qb = $this->createQueryBuilder('r')
            ->leftJoin('r.productions', 'p')->addSelect('p');

        // Os autores (e o docente e a identidade de cada um) só pesam à toa nas abas que não os usam
        if ($withAuthors) {
            $qb->leftJoin('p.authors', 'pa')->addSelect('pa')
                ->leftJoin('pa.matchedResearcher', 'pmr')->addSelect('pmr')
                ->leftJoin('pa.authorIdentity', 'pai')->addSelect('pai');
        }

        if (is_numeric($slugOrId)) {
            $qb->where('r.id = :id OR r.idLattes = :lattes')
               ->setParameter('id', (int)$slugOrId)
               ->setParameter('lattes', (string)$slugOrId);
        } else {
            $qb->where('r.slug = :slug OR r.idLattes = :slug')
               ->setParameter('slug', (string)$slugOrId);
        }

        return $qb->getQuery()->getOneOrNullResult();
    }

    /**
     * Slug para o docente, sem repetir o de outro: dois homônimos teriam a mesma página. Quem já está com o slug o mantém.
     */
    public function uniqueSlug(string $slug, string $idLattes): string
    {
        $taken = $this->getEntityManager()->getConnection()->fetchOne(
            'SELECT 1 FROM researchers WHERE slug = ? AND id_lattes <> ? LIMIT 1',
            [$slug, $idLattes]
        );

        return $taken === false ? $slug : $slug . '-' . $idLattes;
    }
}
