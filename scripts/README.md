# Independent Script Extensions

JamilX loads independent PHP script extensions automatically during bootstrap.

## Extension structure

Create one directory per extension. The directory name and its entry-point filename must match:

```text
scripts/
└── pdf/
    ├── pdf.php
    └── src/
        └── ...
```

The entry point is:

`scripts/<extension-name>/<extension-name>.php`

For example, JamilX automatically loads `scripts/pdf/pdf.php`.

## Independence and availability

- Scripts are plain PHP extensions; they do not need to extend, implement, or call JamilX classes.
- Scripts are loaded once per PHP request.
- Loading happens before JamilX prototypes, services, actions, and installed apps are included.
- Functions and classes declared by a script are available to JamilX code for the remainder of that request.
- Variables declared in the entry point are included in bootstrap scope.
- An extension may load its own supporting files using paths based on `__DIR__`.
- Extensions are loaded in alphabetical directory order.
- A directory without its matching entry-point file is ignored.

Scripts should avoid relying on JamilX internals so they remain independently reusable. Any dependencies required by an extension should be loaded by that extension itself.
