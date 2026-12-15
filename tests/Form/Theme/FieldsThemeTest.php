<?php

declare(strict_types=1);

namespace App\Tests\Form\Theme;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Twig\Environment;

class FieldsThemeTest extends KernelTestCase
{
    public function testRowLinksHelpAndErrorsToWidget(): void
    {
        $form = $this->form()->add('name', TextType::class, ['label' => 'Name', 'help' => 'Some help']);
        $form->submit([]);
        $form->get('name')->addError(new FormError('Too short'));

        $html = $this->render($form, '{{ form_row(form.name) }}');

        self::assertStringContainsString('aria-describedby="f_name_help f_name_errors"', $html);
        self::assertStringContainsString('aria-invalid="true"', $html);
        self::assertStringContainsString('id="f_name_help"', $html);
        self::assertStringContainsString('id="f_name_errors"', $html);
        self::assertStringContainsString('Too short', $html);
        self::assertMatchesRegularExpression('/<label[^>]*for="f_name"[^>]*>\s*Name/', $html);
    }

    public function testValidFieldHasNoAriaState(): void
    {
        $html = $this->render($this->form()->add('name', TextType::class), '{{ form_row(form.name) }}');

        self::assertStringNotContainsString('aria-invalid="true"', $html);
        self::assertStringNotContainsString('aria-describedby', $html);
    }

    public function testTextFieldsUseLargeComponentSize(): void
    {
        $form = $this->form()
            ->add('name', TextType::class)
            ->add('note', TextareaType::class)
            ->add('kind', ChoiceType::class, ['choices' => ['A' => 'a']]);

        $html = $this->render($form, '{{ form_widget(form.name) }}{{ form_widget(form.note) }}{{ form_widget(form.kind) }}');

        self::assertSame(3, substr_count($html, 'rounded-lg'));
        self::assertStringNotContainsString('h-9', $html);
        self::assertStringContainsString('<svg', $html);
    }

    public function testCallerClassesWinOverThemeClasses(): void
    {
        $html = $this->render($this->form()->add('name', TextType::class), "{{ form_widget(form.name, {attr: {class: 'px-2'}}) }}");

        self::assertStringContainsString('px-2', $html);
        self::assertStringNotContainsString('px-4', $html);
    }

    public function testSuffixKeepsWidgetAttributes(): void
    {
        $form = $this->form()->add('email', TextType::class, [
            'attr' => ['suffix' => '@example.org', 'autofocus' => '', 'autocomplete' => 'off'],
        ]);

        $html = $this->render($form, '{{ form_widget(form.email) }}');

        self::assertStringContainsString('@example.org', $html);
        self::assertStringContainsString('name="f[email]"', $html);
        self::assertStringContainsString('autocomplete="off"', $html);
        self::assertStringContainsString('autofocus', $html);
        self::assertStringNotContainsString('suffix=', $html);
    }

    public function testFileInputKeepsNativeButton(): void
    {
        $html = $this->render($this->form()->add('file', FileType::class), '{{ form_widget(form.file) }}');

        self::assertStringContainsString('type="file"', $html);
        self::assertStringNotContainsString('file:', $html);
    }

    public function testCheckboxAndSubmitRenderThroughComponents(): void
    {
        $form = $this->form()
            ->add('agree', CheckboxType::class, ['label' => 'Agree'])
            ->add('save', SubmitType::class, ['label' => 'Save']);

        $html = $this->render($form, '{{ form_row(form.agree) }}{{ form_widget(form.save) }}');

        self::assertStringContainsString('type="checkbox"', $html);
        self::assertStringContainsString('checked:bg-primary', $html);
        self::assertMatchesRegularExpression('/<button[^>]*type="submit"[^>]*>\s*Save\s*<\/button>/', $html);
    }

    private function form(): FormInterface
    {
        self::bootKernel();

        return self::getContainer()->get('form.factory')->createNamed('f', FormType::class, null, ['csrf_protection' => false]);
    }

    private function render(FormInterface $form, string $template): string
    {
        $twig = self::getContainer()->get(Environment::class);

        return $twig->createTemplate("{% form_theme form 'Form/fields.html.twig' %}".$template)->render(['form' => $form->createView()]);
    }
}
