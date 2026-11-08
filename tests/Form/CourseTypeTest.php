<?php

namespace App\Tests\Form;

use App\Dto\Admin\Course\CourseInput;
use App\Form\Admin\CourseType;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Form\FormFactoryInterface;

class CourseTypeTest extends KernelTestCase
{
    public function testMultipleLevelsAreRenderedAndSubmittedAsStableValues(): void
    {
        self::bootKernel();
        $input = new CourseInput();
        $input->level = ['BEGINNER', 'ADVANCED'];
        $form = self::getContainer()->get(FormFactoryInterface::class)->create(CourseType::class, $input, [
            'csrf_protection' => false,
        ]);

        $view = $form->get('level')->createView();
        self::assertTrue($view->vars['multiple']);
        self::assertSame(['BEGINNER', 'ADVANCED'], $view->vars['value']);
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
            'level' => ['INTERMEDIATE', 'ADVANCED'],
            'published' => false,
            'metaTitle' => '',
            'metaDescription' => '',
            'category' => '',
        ]);

        self::assertTrue($form->isSynchronized());
        self::assertTrue($form->isValid(), (string) $form->getErrors(true));
        self::assertSame(['INTERMEDIATE', 'ADVANCED'], $input->level);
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
            'level' => ['UNKNOWN'],
            'category' => '',
        ]);

        self::assertFalse($form->isValid());
        self::assertSame([], $input->level);
    }
}
