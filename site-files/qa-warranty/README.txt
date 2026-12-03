surfaceshield-warranty smoke test (ported from HeatFence's suite, much smaller).
Run on the server from the site's webroot:
  wp eval-file qa-smoke.php setup     # asserts desk rules, leaves one ZZQA install, prints phone|reference
  (open /warranty-check/?contact=<phone>&reference=<ref>&certificate=1 to eyeball)
  wp eval-file qa-smoke.php cleanup   # deletes every ZZQA install and place
Only ZZQA-named records are ever touched.
