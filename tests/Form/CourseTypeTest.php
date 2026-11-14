<?php

namespace App\Tests\Form;

use App\Dto\Course\CourseInput;
use App\Enum\CourseLevelEnum;
use App\Form\Course\CourseType;
use App\Tests\Helper\DtoFactoryTrait;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Form\FormFactoryInterface;

class CourseTypeTest extends KernelTestCase
{
    use DtoFactoryTrait;

    public function testLevelIsRenderedAndSubmittedAsStableValue(): void
    {
        self::bootKernel();
        $input = $this->createCourseInput(['level' => CourseLevelEnum::BEGINNER]);
        $form = self::getContainer()->get(FormFactoryInterface::class)->create(CourseType::class, $input, [
            'csrf_protection' => false,
        ]);

        $view = $form->get('level')->createView();
        self::assertSame(
            ['BEGINNER', 'INTERMEDIATE', 'ADVANCED'],
            array_map(static fn ($choice) => $choice->value, $view->vars['choices']),
        );
        self::assertSame(
            ['common.beginner', 'common.intermediate', 'common.advanced'],
            array_map(static fn ($choice) => $choice->label, $view->vars['choices']),
        );

        $form->submit([
            'title' => 'Example course',
            'slug' => 'example-course',
            'level' => 'INTERMEDIATE',
            'published' => false,
            'metaTitle' => '',
            'metaDescription' => '',
            'category' => '',
        ]);

        self::assertTrue($form->isSynchronized());
        self::assertSame(CourseLevelEnum::INTERMEDIATE, $input->level);
    }

    public function testUnknownLevelIsRejected(): void
    {
        self::bootKernel();
        $input = new CourseInput();
        $form = self::getContainer()->get(FormFactoryInterface::class)->create(CourseType::class, $input, [
            'csrf_protection' => false,
        ]);
        $form->submit([
            'title' => 'Example course',
            'slug' => 'example-course',
            'level' => 'UNKNOWN',
            'category' => '',
        ]);

        self::assertFalse($form->isValid());
        self::assertFalse(isset($input->level));
    }
}
