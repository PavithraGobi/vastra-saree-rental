# TODO

- [x] Fix `admin/dashboard.php` revenue column mismatch (`rental_amount` -> `total_amount`).
  Verified 2026-12-20: dashboard queries and display already use `total_amount`; no `rental_amount` references remain in the repository.
- [x] Remove dead-code duplicate checkout logic + include-time execution from `includes/validation.php`.
  Verified 2026-12-20: the file now contains shared helper functions only, with no duplicate checkout page logic.
- [x] Run syntax checks on the edited PHP files.
  Verified 2026-12-20 with a PHP parser: `admin/dashboard.php` and `includes/validation.php` parse successfully.

## Remaining polish

- [ ] Add screenshots and a compressed demo video to the README.
- [ ] Deploy the PHP application and ML service.
- [ ] Remove hardcoded `/vastra/` paths.
- [ ] Select and add a license.
