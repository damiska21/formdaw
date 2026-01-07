{ pkgs, ... }:

{
  packages = [
    pkgs.php
    pkgs.php.packages.composer
    pkgs.mariadb
  ];

  services.mysql.enable = true;

  processes = {
    phprun.exec = "php -S 0.0.0.0:8080 -t public";
    codium.exec = "cursor .";
  };
}
