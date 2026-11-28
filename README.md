# average-contract-value-calc

A PHP command-line tool and library for [average contract value](https://www.onegtmlab.dev/glossary/average-contract-value) (ACV): the mean and
median yearly value of your contracts, overall and by segment. A multi-year deal can be given as total value and term in months and
is normalised to a yearly figure. Offline, no dependencies. Built by [OneGTMLab](https://www.onegtmlab.dev/glossary/average-contract-value) (GTM engineering for B2B teams).

```bash
composer require jaizendra-netizen/average-contract-value-calc
```

```csv
customer,annual_value,segment,total_value,term_months
a,12000,smb,,
b,"24,000",smb,,
c,,mid,90000,36
d,60000,mid,,
```

```bash
vendor/bin/acv contracts.csv
# contracts 4, total 126,000, ACV 31,500, median 27,000
#   mid              2 contracts  ACV 45,000
#   smb              2 contracts  ACV 18,000
```

The median sits beside the mean because one very large contract pulls the mean up. See the
[ACV glossary entry](https://www.onegtmlab.dev/glossary/average-contract-value).

## Test

```bash
php tests/run.php
```
