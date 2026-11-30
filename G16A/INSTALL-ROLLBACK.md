# G16-A installation and rollback — review correction

## Staging-only status transitions

The English translation starts as Draft. Preview is suitable for editor-only visual inspection, but cannot prove guest permalink, login, and redirect flows. Full acceptance testing requires the EN page to be temporarily Published **only on staging** after an authorized operator confirms staging-level access control prevents public access. Run the tests in a short approved window and restore the page to Draft immediately afterward. If staging access restriction is not confirmed, do not publish; mark guest acceptance tests blocked.

No production publication or deployment is authorized. The code candidate remains uninstalled until hash verification, protected-function checks, PHP lint, review, and separate installation approval all pass.
