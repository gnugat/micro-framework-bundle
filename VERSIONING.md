# Versioning and branching models

This file explains the versioning and branching models of this project.

## Versioning

The version numbers look like `MAJOR.MINOR.PATCH`:

* `MAJOR.MINOR` is the version of Symfony (e.g. use 8.2 with Symfony 8.2)
* `PATCH` is for the changes in the bundle: fixes, but also new features

| MicroFrameworkBundle | Symfony | PHP   | Previously |
|----------------------|---------|-------|------------|
| 8.2                  | 8.2     | 8.4   | 0.12       |
| 8.1                  | 8.1     | 8.4   | 0.11       |
| 8.0                  | 8.0     | 8.4   | 0.10       |
| 7.4                  | 7.4     | 8.2   | 0.9        |
| 6.4                  | 6.4     | 8.1   | 0.8        |
| 5.4                  | 5.4     | 7.2.5 | 0.7        |
| 4.4                  | 4.4     | 7.1.3 | 0.6        |

With Symfony 3, use 0.5.

### Backward compatibility

Breaking changes are only made in new `MAJOR` versions, after a deprecation in a previous version. This covers:

* the configuration and the parameters described in the [documentation](doc/01-installation.md)
* the commands, with their arguments and options
* the services that can be autowired
* the `GnugatMicroFrameworkBundle`, `KernelApplication`, `SingletonTestKernel` and `StderrApplicationTester` classes

The other classes are internal: they can change in any version.

> **Note**: This starts from 8.2. As 8.0 and 8.1 come from 0.10 and 0.11, there are still breaking changes between them
> and 8.2, here's [the list](https://github.com/gnugat/micro-framework-bundle/blob/main/CHANGELOG.md).

## Branching Model

The branching is inspired by [@jbenet](https://github.com/jbenet)
[simple git branching model](https://gist.github.com/jbenet/ee6c9ac48068889b0912):

> 1. `master` must always be deployable.
> 2. **all changes** are made through feature branches (pull-request + merge)
> 3. rebase to avoid/resolve conflicts; merge in to `master`
