<?php

namespace App\Service\Admin;

use App\Dto\Admin\Course\CourseInput;
use App\Entity\Course;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\ObjectMapper\ObjectMapperInterface;

class CourseService
{
    public function __construct(private readonly EntityManagerInterface $entityManager, private readonly ObjectMapperInterface $mapper)
    {
    }

    public function createCourse(CourseInput $courseInput): Course
    {
        $course = $this->mapper->map($courseInput, Course::class);
        $this->entityManager->persist($course);
        $this->entityManager->flush();
        return $course;
    }
    public function updateCourse(Course $course, CourseInput $input): Course
    {
        $this->mapper->map($input, $course);
        $this->entityManager->flush();
        return $course;
    }
    public function deleteCourse(Course $course): void
    {
        $this->entityManager->remove($course);
        $this->entityManager->flush();
    }
}
