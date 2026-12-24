# Abeias Burguer – Web

Sistema de pedidos para hamburgueria, desenvolvido como TCC no IFMG Campus Formiga.

**Site:** https://abeias.wasmer.app

## Funcionalidades
- Login com áreas de administrador e cliente
- Cardápio e pedidos
- Painel administrativo com relatórios de vendas por período
- API usada pelo aplicativo mobile

## Tecnologias
PHP, Laravel 13, MySQL, Blade, Bootstrap 5 e Cloudinary

## Como rodar
1. `composer install`
2. `cp .env.example .env`
3. Configure o banco e o Cloudinary no `.env`
4. `php artisan key:generate`
5. `php artisan migrate --seed`
6. `php artisan serve`

## Aplicativo mobile
https://github.com/MiguelHenriqueDevJR/AbeiasFlutter_

