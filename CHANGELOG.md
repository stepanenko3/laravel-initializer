# Release Notes

## 2.0.0 (unreleased)

- Requires PHP 8.2+ and Laravel 12 or 13 (`symfony/process` 7.2+ or 8).
- Fixed: a step that threw an `Error` (for example a `TypeError`) stopped the whole command; it now fails
  only its step, like an exception.
- Fixed: an unknown artisan command threw while its title was shown and stopped the command.
- Fixed: `publish()` / `publishTag()` with several providers or tags only reported the last one: a
  failure followed by a success passed, and a stale error could be repeated.
- Fixed: `MakeCronTask` added the line again on every run, and broke on a path with spaces; it fails
  when the crontab cannot be updated.
- Fixed: the supervisor jobs wrote `...conf.dqueue.conf` for a path without a trailing slash, and
  reported success when the file could not be written.
- README: usage.
- Tests (PHPUnit, Testbench) and CI.
