# Pint

## Check

```sh
ddev exec -d /var/www/html ./vendor/bin/pint --test \
    --config=/var/www/narsil-skills/pint.json \
    /var/www/narsil-cms
```

## Fix

```sh
ddev exec -d /var/www/html ./vendor/bin/pint \
    --config=/var/www/narsil-skills/pint.json \
    /var/www/narsil-cms
```
