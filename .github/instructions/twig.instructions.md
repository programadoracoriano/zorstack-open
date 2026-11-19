---
description: This file describes the Twig coding style for the project.
applyTo: "templates/**/*.html.twig"
---
# Twig Instructions
These instructions describe the coding style and best practices for working with Twig templates in this project.

## General Guidelines
- Use consistent indentation (usually 2 spaces) for nested elements.
- Use meaningful and descriptive variable names.
- Keep template logic simple and avoid complex computations within the template.
- Use Twig's built-in filters and functions whenever possible.
- Comment your code where necessary to explain non-obvious logic.

## Scope & Strict Boundaries (Front-End Only)
- **NEVER modify, create, or delete backend files** (e.g., `src/Controller/`, `src/Entity/`, `src/Repository/`, `src/Service/`, `config/`, or any `.php` files).
- Restrict all edits strictly to front-end assets: `templates/**/*.html.twig`, `assets/**/*.js`, `assets/controllers/**/*_controller.js`, and CSS/Tailwind files.
- If a requested front-end change requires a new variable, route, or backend adjustment, **do not edit PHP files**; instead, explain briefly what needs to be exposed from the Symfony backend and proceed only with the Twig/front-end implementation using placeholders or null-coalescing (`??`).

## Template Structure
- Organize templates into logical sections and use includes or extends to avoid duplication.
- Keep the main template files clean and delegate complex logic to smaller, reusable templates.
- Use blocks to define sections that can be overridden in child templates.

## Filters and Functions
- Prefer using built-in Twig filters and functions over custom implementations.
- When creating custom filters or functions, ensure they are well-documented and tested.

## Variables and Context
- Avoid polluting the global context with unnecessary variables.
- Pass only the required variables to included templates.
- Use descriptive names for variables to make the template self-explanatory.
- Avoid using magic numbers or hard-coded values; define them as variables or constants instead.

## Error Handling
- Use Twig's built-in error handling mechanisms to gracefully handle missing variables or invalid data.
- Avoid suppressing errors silently; always provide meaningful feedback or fallback values.

## Best Practices
- Keep templates DRY (Don't Repeat Yourself) by reusing components and macros.
- Use macros for repetitive template code to improve maintainability.
- Validate and sanitize input data before rendering it in the template.
- Regularly review and refactor templates to maintain readability and performance.
- Avoid embedding business logic in templates; keep it in the backend code.
- Use template inheritance to create a consistent layout and structure across the project.
- Avoid excessive nesting of includes and extends to maintain template readability.
- Keep the use of complex conditional logic within templates to a minimum; prefer handling it in the backend.
- Avoid using raw HTML within templates; use Twig's escaping mechanisms to prevent XSS vulnerabilities.
- Regularly update and review custom filters and functions to ensure they follow security best practices.
- Avoid using deprecated Twig features and keep the templates compatible with the latest Twig version.
- Regularly review and update the project's Twig version to benefit from performance improvements and security patches.