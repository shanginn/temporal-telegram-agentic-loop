# Telegram Bot

## Установка

```bash
composer install
./vendor/bin/rr get
```

## Конфигурация

```bash
cp .env.sample .env
# Отредактируйте .env, добавьте токены
```

## Запуск

```bash
# 1. Запустить Temporal Server на localhost:7233
# https://docs.temporal.io/cli/server#start-dev-server

temporal server start-dev

# 2. Запустить debug UI (опционально)

./vendor/bin/trap --ui

# 3. Запустить проект

./rr serve
```
