# Contributing

Development happens in the main Sure Formation repository, and this repository is a read-only mirror of the `laravel` folder there. Issues and pull requests are welcome on GitHub at https://github.com/Sureformation/sureformation-laravel. We review accepted pull requests and port them to the main repository, and they then appear here in the next sync.

Before you open a pull request:

- Keep the change small and focused, and explain the problem it solves.
- Add or update tests where the folder has tests.
- Add a line to `CHANGELOG.md` under "Unreleased".

For security problems, follow `SECURITY.md` instead of opening an issue.

## Running the tests

The package needs `sureformation/sureformation-php`. Once that is on Packagist, `composer install && vendor/bin/phpunit` is enough. Until then, in the main repository use a local manifest so `composer.json` stays clean:

```bash
cd sdks/laravel
php -r '$c=json_decode(file_get_contents("composer.json"),true);$c["repositories"]=[["type"=>"path","url"=>"../php","options"=>["symlink"=>false,"versions"=>["sureformation/sureformation-php"=>"0.1.0"]]]];$c["require"]["sureformation/sureformation-php"]="^0.1";file_put_contents("composer.local.json",json_encode($c,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES));'
COMPOSER=composer.local.json composer update --prefer-dist
vendor/bin/phpunit
rm -rf vendor composer.local.json composer.local.lock
```

`composer.local.json` and its lock file are git-ignored.
