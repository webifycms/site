---
title: 'WebifyCMS December Update — Theme Architecture Lands, Foundations Tighten'
slug: webifycms-december-2026-state-update
date: '2026-12-17'
category: 'Update'
author: 1
---

# WebifyCMS December Update — Theme Architecture Lands, Foundations Tighten

It has been a quiet stretch on the publication since the [October update](/publishing/webifycms-october-update-infrastructure-underway), but the repositories have not been idle. This post is a grounded snapshot of where WebifyCMS stands, based on the latest work across the packages.

The short version: the theme architecture is now real in `ext-base`, the app skeleton wires extensions and themes together, and `theme-canvas` has been reshaped around plain HTML templates. The end-to-end user and admin experience is still being assembled.

## The Big Shift: Theme Architecture in `ext-base`

The most important foundation work landed in [`ext-base`](https://github.com/webifycms/ext-base). Three recent changes define the current direction:

- **Theme architecture implemented** ([#12](https://github.com/webifycms/ext-base/pull/12)) — the shared kernel now understands themes as data. A theme provides a `theme.json` manifest, HTML layouts, page fragments, and partials. The kernel is responsible for parsing templates, composing regions, and rendering the response.
- **Asset publishing and watch flow** ([#14](https://github.com/webifycms/ext-base/pull/14)) — extensions and themes can publish assets through a shared flow, with console support for publishing during development. This is the plumbing behind serving theme and extension assets without manual copying.
- **Template engine fixes** ([#16](https://github.com/webifycms/ext-base/pull/16)) — follow-up fixes to template parsing and composition (document parsing, data binding, partial inclusion, and region composition) to make nested template structures behave correctly.

This matters because it makes the “theme” concept concrete. A theme is no longer an idea in the roadmap; it is a contract the core can load and render.

## `theme-canvas`: Plain HTML, No PHP

[`theme-canvas`](https://github.com/webifycms/theme-canvas) has been reworked to match that contract. The theme now ships as data and files only:

- a `theme.json` manifest that declares the theme identity and layouts,
- plain HTML layouts and templates (`layouts/default.html`, `layouts/admin.html`, `home.html`, `error.html`, partials),
- plain CSS/JS assets organized under `assets/`,
- no PHP, no service provider, and no build tool required by the theme itself.

The default layout targets page/home templates, while the admin layout declares the `content` region and required data such as `year`. The theme also documents a versioned Canvas UI contract (tokens, reset, and shared `canvas-*` components) so extensions can build on a stable visual surface.

Its shape is now aligned with the core renderer.

## The App Skeleton Wires It Together

The [`app`](https://github.com/webifycms/app) repository reflects the same shift. Recent commits added theme support and cleaned up template rendering and error handling. The application config now shows the intended assembly:

- `UserExtension` and `AdminExtension` are registered as extensions.
- The default theme is set to `canvas`.
- Templates live under the application's `templates/` directory.
- Bootstrappers register routes, console commands, and the assets owner.

In other words, the app skeleton is no longer just an `ext-base` foundation — it is becoming the place where the core, extensions, and a theme are wired into one runnable application.

## `ext-admin` and `ext-user`: Prepared, Not Finished

The two extensions that unlock the first real CMS workflow are moving, but they are not finished end-to-end.

- **`ext-admin`** has recent work around admin configuration and panel presentation, including plain-HTML dashboard templates and refined admin location/config handling. This is active integration work rather than a finished release.
- **`ext-user`** has recent commits that prepare it for the new theme flow and keep the codebase aligned with current tooling (keeping templates in the repository, adopting dev-tools 1.3, and refactoring around renamed contracts). The domain layer remains the solid base completed earlier; the full infrastructure and user-facing flow are still being brought together.

The honest state is that the pieces are aligning around the same architecture, but the complete registration → login → admin management experience is not ready to call beta yet.

## Tooling and Installer

Around the edges, the developer experience continues to improve:

- [`dev-tools` 1.3.0](/publishing/webifycms-dev-tools-1-3-0-cleaner-code-branded-errors) shipped with the branded Whoops error page, stricter defaults, and the `tools/` config layout.
- The [`installer`](https://github.com/webifycms/installer) has been updated to support the newer extensions and theme flow, including asset publishing during installation.

These are not headline CMS features, but they reduce friction for anyone building or testing the stack.

## What This Means Right Now

Today, WebifyCMS is best described as an alpha framework and app skeleton with a real, working architectural core:

- you can explore a Clean Architecture codebase with enforced boundaries,
- you can run the app skeleton and the website codebase built on `ext-base`,
- you can see the theme system taking shape as plain HTML templates rendered by the kernel,
- you can follow extension development in the open.

What you should not expect yet is a finished, manageable CMS. The admin and user journeys still need the remaining infrastructure, UI wiring, and end-to-end testing before the first beta.

## What Comes Next

The next milestone is the same as before, but the path is clearer now:

1. finish the `ext-user` infrastructure and HTTP flow,
2. complete the `ext-admin` screens and extension integration on top of the shared theme/admin layout,
3. keep `theme-canvas` stable as the default front-end and admin-facing theme,
4. wire the full flow together in the app skeleton and installer, then cover it with end-to-end tests.

When those pieces click, WebifyCMS can move from “solid foundation” to a beta you can actually manage.

## How to Get Involved

WebifyCMS is fully open source under the MIT license. If you want to see the current state up close, the code is the best place to look:

- **WebifyCMS on GitHub:** <https://github.com/webifycms>
- **Base (shared kernel):** <https://github.com/webifycms/ext-base>
- **App skeleton:** <https://github.com/webifycms/app>
- **User extension:** <https://github.com/webifycms/ext-user>
- **Admin extension:** <https://github.com/webifycms/ext-admin>
- **Canvas theme:** <https://github.com/webifycms/theme-canvas>
- **Documentation:** <https://webifycms.com/docs>
- **Contributing:** <https://webifycms.com/contributing>

Try the stack, read the commits, open an issue, or send a pull request. The project is moving in the open, and careful feedback is useful at this stage.
