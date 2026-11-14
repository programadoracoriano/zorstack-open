# Copilot instructions

## Project overview

- PHP 8.4 / Symfony 8.1 application. Application classes use the `App\` namespace and live under `src/`; tests use `App\Tests\` under `tests/`.
- Stack in use: Doctrine ORM, Symfony Forms, Security, ObjectMapper, Twig, Symfony UX (Twig Components, Live Components, Icons), Vich Uploader, and Liip Imagine. Check `composer.json` and neighboring code before adding a dependency.
- Organize code by feature. Mirror the feature namespaces (for example `Controller/Admin`, `Service/Post`, `Dto/Post`, `Entity`) in `tests/` and `templates/`.

## PHP and Symfony

- Use native parameter, return, property, and nullable types on all new code. Prefer enums and domain types over untyped strings (for example `CourseLevelEnum`).
- Use PHPDoc only where native types can't express the contract: Doctrine collection generics (`@return Collection<int, Post>`), array element types (`@var list<string>`), and type refinements. Don't repeat native types in PHPDoc.
- Use PHP 8 attributes for metadata: `#[Route]`, `#[IsGranted]`, `#[MapEntity]` on arguments, and `#[ORM\...]` on entities. The project uses no YAML or XML routing.
- Keep controllers thin. Extend `AbstractController`, take dependencies through the constructor, and delegate application work to services. Return typed `Response` or `RedirectResponse`, render Twig templates, and redirect by route name (`redirectToRoute`).
- Inject dependencies through constructor property promotion and rely on autowiring and autoconfiguration (`config/services.yaml` registers `src/` as services). Use explicit `#[Autowire]` for parameters or env values. Avoid YAML service definitions unless the autowiring can't express the case.
- Mark constructor dependencies `readonly` in new classes. Existing code is mixed (`PostService` and `PostController` use it, `UserService` doesn't), so follow the class you're editing when it differs.
- Keep persistence in services and repositories, not controllers. Use the injected `EntityManagerInterface` and repositories. Wrap a multi-step change that must be atomic in `wrapInTransaction()`, as `PostService::movePost()` does, and use `LockMode::PESSIMISTIC_WRITE` for ordering changes that must not race.
- Entities declare attribute-mapped properties with native types and explicit nullability/defaults. Setters are fluent and return `static`. Initialize collections in the constructor and keep both sides of a relationship in sync (see `Course::addPost()` and `User::addPost()`).
- Follow the PHP-CS-Fixer config (`.php-cs-fixer.dist.php`): `@PSR12`, short array syntax, alphabetized imports, single-quoted strings, no unused imports, and trailing commas in multiline arrays. The config covers `src/` and `tests/`.
- Only comment code that needs clarification. Don't add comments that restate the code.

## Tests

- Put tests in `tests/` under the matching area (`Controller`, `Entity`, `Service`, `Form`) and name them `*Test.php`.
- Use `PHPUnit\Framework\TestCase` for isolated unit tests of entities and services.
- Controller unit tests extend `App\Tests\Controller\ControllerUnitTestCase` and install mocked collaborators with `setControllerServices()`. Use `createRouter()` and `createTwig()` helpers where they fit.
- Use `Symfony\Bundle\FrameworkBundle\Test\WebTestCase` for kernel, container, authentication, or Live Component tests (see `SearchPostsTest`).
- Use PHPUnit mocks or stubs for collaborators: `createMock` when you verify calls, `createStub` when you only need return values.
- Name test methods `test<Behavior>(): void` and assert with `self::assert*`. Cover rejection and error paths for important boundaries (see `PostOrderingTest::testRejectsInvalidDirections`).
- Run the suite with `php bin/phpunit`.

## Twig templates

- Keep templates in `templates/`, grouped by feature and context (`admin/post/`, `public/post/`). Reuse includes from `templates/components/` before writing new markup.
- Match the syntax of neighboring templates:
  - Single-quoted template names and filter arguments, e.g. `'admin.posts.title'|trans`.
  - Route generation with `path('route_name', { param: value })`.
  - Multiline `include ... with { ... }` maps with keys in unquoted `key: value` form.
  - Icons with `ux_icon('tabler:name', { class: '...' })`.
  - Translations with `|trans({'default': '...'})` when a fallback is needed, as in `templates/public/post/details.html.twig`.
- Rely on autoescaping. Add explicit escaping only for a specific context, e.g. `post.title|e('js')` inside an `onclick` attribute.
- Format Twig with the Prettier config (`.prettierrc`) using the `@zackad/prettier-plugin-twig` plugin: 4-space indentation, 120-character print width, single quotes. Keep Twig delimiters and HTML attributes valid after formatting.
- Lint Twig with `vincentlanglet/twig-cs-fixer` (installed as a dev dependency) when editing templates.
