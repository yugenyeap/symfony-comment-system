<?php

namespace App\Repository;

use App\Entity\Comment;
use Doctrine\ORM\QueryBuilder;

class CommentRepository extends \Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository
{
    public function __construct(\Doctrine\Persistence\ManagerRegistry $registry)
    {
        parent::__construct($registry, Comment::class);
    }
    
    public function getParentCommentsQuery(): QueryBuilder
    {
        return $this->createQueryBuilder('c')
            ->where('c.parent IS NULL')
            ->orderBy('c.createdAt', 'DESC');
    }

    public function getRepliesQuery(Comment $comment): QueryBuilder
    {
        return $this->createQueryBuilder('c')
            ->where('c.parent = :parent')
            ->setParameter('parent', $comment)
            ->orderBy('c.createdAt', 'DESC');
    }
}
