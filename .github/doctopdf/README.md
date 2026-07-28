# DocToPdf PHP runtime build

Fork-local build of a static Windows `php.exe` with **`ext-com_dotnet`** compiled in,
for the Legito DocToPdf microservice (`new COM('Word.Application')`).

Everything here is fork-only — none of it is intended for an upstream PR.

| File | Purpose |
|---|---|
| `doctopdf-craft.yml` | the build config (PHP version, extension list, SAPIs) |
| `verify-runtime.php` | post-build check that the required extensions are actually in the binary |
| `../workflows/doctopdf-build-php-windows.yml` | CI: build, verify, package, release |

## Building

### In CI (normal path)

Actions → *DocToPdf — build PHP (Windows x64, com_dotnet)* → **Run workflow**.
Produces `php-<version>-com_dotnet-win-x64.zip` as an artifact (90 days).

### Locally on Windows

```powershell
.\bin\setup-runtime.ps1          # only if you have no PHP >= 8.4 / composer
composer install --no-dev
.\bin\spc doctor -y              # must be separate — see below
.\bin\spc craft .github\doctopdf\doctopdf-craft.yml
.\buildroot\bin\php.exe .github\doctopdf\verify-runtime.php
```

`doctor -y` downloads vswhere, 7za and MSYS2. Visual Studio is auto-detected —
StaticPHP v3 no longer uses `php-sdk-binary-tools`, and `--with-sdk-binary-dir` /
`--vs-ver` are gone.

**`doctor` has to be its own command, and `craft-options.doctor` is `false`.**
`DoctorCommand::handle()` sets `SPC_SKIP_TOOLCHAIN_CHECK` before running checks;
craft's inline doctor (`CraftCommand.php:53`) does not. Without that flag the first
autofix, `install-vswhere`, calls `PackageInstaller::run()` →
`GlobalEnvManager::afterInit()` → `MSVCToolchain::afterInit()` →
`WindowsUtil::findVisualStudio()`, which throws `vswhere.exe not found, please run
'doctor' command first` — for the tool it is in the middle of installing. Upstream
bug in 3.0.0-alpha1; re-check after upgrading spc.

The config is not called `craft.yml` because upstream's `.gitignore` ignores that
name at any depth; `spc craft` takes the path as an argument instead.

## Releasing

Tag format is `doctopdf-php-<php-version>-<build>`:

```bash
git tag doctopdf-php-8.5.8-1 && git push origin doctopdf-php-8.5.8-1
```

That runs the same workflow on the tag and publishes four assets:

| Asset | |
|---|---|
| `php-<ver>-cli-win-x64-com_dotnet.exe` | the CLI binary on its own |
| `php-<ver>-micro-win-x64-com_dotnet.sfx` | phpmicro on its own |
| `php-<ver>-com_dotnet-win-x64.zip` | both, plus licenses, `extensions.txt`, craft config, `BUILD-INFO.txt` |
| `SHA256SUMS.txt` | checksums |

The binaries ship standalone as well as bundled so consumers can fetch just what
they need — e.g. pull `micro.sfx` at build time instead of vendoring it into a repo.

**The tag's PHP version is checked against the binary.** `php-version` in the craft
file is pinned to major.minor, so php.net serves whatever the latest 8.5.x is on the
day the tag builds. A tag claiming `8.5.8` that produces `8.5.9` fails the build
rather than publishing a release whose name lies. Either re-tag, or pin the full
version in `doctopdf-craft.yml` (`php-version: '8.5.8'` — the php.net release API
accepts a full version).

Upstream's `release-build.yml` is unrelated — it releases the `spc` tool itself,
and its S3 publish step is gated on `github.repository == 'crazywhalecc/static-php-cli'`,
so it can never publish from this fork.

If you'd rather keep the runtime next to the app artifacts, upload the same zip to
`nexus.legito.com/repository/doctopdf/` from the DocToPdf GitLab pipeline instead.

## Packing DocToPdf into a single exe

The build also emits `micro.sfx`, so the box-built phar can become one binary:

```powershell
.\buildroot\bin\php.exe bin\spc micro:combine doctopdf.phar -M micro.sfx -O doctopdf.exe
```

`enable-micro-win32` is deliberately left off — nssm supervises the service and
needs stdout/stderr, which a GUI-subsystem binary does not have.

## Patches this fork carries against upstream core

Keep these when rebasing on upstream — both are v3-alpha bugs, so re-test after
upgrading spc and drop them once fixed upstream.

| File | Change |
|---|---|
| `src/Package/Target/php.php` | `beforeBuild()` passed a positional array to `ApplicationContext::invoke()`, but `CallbackInvoker` resolves by type/parameter name only, so `patchHardcodedINI`'s `$php_source_dir` was unresolvable. Only reachable when `with-hardcoded-ini` is set — which this build does. |

Everything else is additive and lives under `.github/`.

## Caveats

- **CI cannot prove COM automation works.** There is no Word on the runner and
  StaticPHP ships no smoke test for `com_dotnet`. `verify-runtime.php` only
  confirms the extension is compiled in and the `COM` class is registered.
  Verify on a real Word host:
  `php.exe -r "$w = new COM('Word.Application'); echo $w->Version;"`

  **Verified 2026-07-28** against a real Word install using the
  `doctopdf-php-8.5.8-1` binaries (built from spc `779f6163`): COM automation
  works. Statically linking PHP does not break COM — OLE resolves through
  `oleaut32`/`ole32` at run time and needs no shared-extension loading.
- **Static PHP has no `dl()`.** Anything missing from `doctopdf-craft.yml` cannot
  be added later without a rebuild.
- **This fork tracks StaticPHP v3, currently `3.0.0-alpha1`.** Pin to a known-good
  commit before shipping; `BUILD-INFO.txt` in each zip records which one produced it.
