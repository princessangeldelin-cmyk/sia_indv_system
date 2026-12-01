# LaraCarte POS Project Context

## Technology

- Laravel 12 and PHP 8.2+
- Livewire 3, Blade, Alpine.js, and Tailwind CSS 3
- MySQL in production
- Thermal receipt printing through the browser

## Project Scope

This application is a restaurant POS. Keep changes focused on the cashier workflow and its required supporting features: catalog, categories, inventory, dine-in tables, settings, cashier access, order history, checkout, and receipt printing. Do not add customer self-ordering, kitchen displays, loyalty, promotions, analytics, or Super Admin modules.

## Development Guidelines

- Keep application behavior in Livewire components where appropriate.
- Use Eloquent relationships and existing project patterns.
- Read configurable store, tax, and service-charge values from the settings model rather than hardcoding them.
- Use `wire:model.live` for inputs that need immediate updates and `wire:loading` for submit feedback.
- Use English for user-facing text.
- Keep code production-ready, validate inputs, and preserve existing behavior outside the requested change.
