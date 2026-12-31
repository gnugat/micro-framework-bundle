# Versioning and branching models

This file explains the versioning and branching models of this project.

## Versioning

The version numbers look like `0.MINOR.PATCH`:

* there's a new `MINOR` version for each version of Symfony
* all the other changes are in `PATCH` versions: fixes, but also new features and changes of behaviour

As Composer installs new `PATCH` versions with `composer update`, read the [changelog](CHANGELOG.md) before updating.

| MicroFrameworkBundle | Symfony |
|----------------------|---------|
| 0.12                 | 8.2     |
| 0.11                 | 8.1     |
| 0.10                 | 8.0     |
| 0.9                  | 7.x     |
| 0.8                  | 6.4     |
| 0.7                  | 5.4     |
| 0.6                  | 4.4     |
| 0.5                  | 3.x     |

## Branching Model

The branching is inspired by [@jbenet](https://github.com/jbenet)
[simple git branching model](https://gist.github.com/jbenet/ee6c9ac48068889b0912):

> 1. `main` must always be deployable.
> 2. **all changes** are made through feature branches (pull-request + merge)
> 3. rebase to avoid/resolve conflicts; merge in to `main`
