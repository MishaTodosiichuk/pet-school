# Project Rules

These rules are mandatory for every task in this repository.

## Always

- Follow project skills from `.claude/skills`.
- Read relevant existing files before editing.
- Make minimal changes.
- Do not invent architecture.
- Do not add placeholder logic.
- Do not touch unrelated files.
- Do not do broad refactors during narrow fixes.
- Use existing project patterns.
- Verify changes with available project commands.

## Фронтенд

- Перед любой вёрсткой, правкой Vue/Blade/SCSS прочитать и соблюдать `.claude/frontend-guidelines.md`.
- Публичная часть и auth-страницы — Vue 3 + Pinia + TypeScript (auth — Blade Breeze): стили на Tailwind, где это
  возможно; SCSS (`<style lang="scss" scoped>`) только для того, чего нет в Tailwind. Пустой блок `<style>` удалять.
- Админка — Blade + AdminLTE (Bootstrap 4) + jQuery: раскладка на классах Bootstrap 4 (`row`/`col-*`, `d-flex`,
  `w-100` и т.д.; `gap-*` в Bootstrap 4 нет). Tailwind в админке не подключать.
- Перед новым UI-блоком искать готовый компонент или паттерн в проекте (Vue-компоненты в
  `resources/js/modules/*/components`, Blade-партиалы в `resources/views/admin/includes`) и использовать его, а не
  верстать свой аналог.

## Ревью MR

- Обновление `composer.lock` внутри MR (в том числе на десятки пакетов, включая рантайм, при
  неизменном `composer.json`) — стандартная практика проекта. Находкой не считается.
- Этот пункт не выносится ни в блокеры, ни в существенное, ни в мелочи, ни в риски, ни в
  «что не проверено». Не предлагать выносить lock отдельным MR.
- Scope модели — только простой фильтр (`where`/`whereHas`/`whereIn`). Бизнес-правило, построение сложного
  запроса или сырой SQL в модели (`selectRaw`/`whereRaw`/`orderByRaw`, `getGrammar()`, `CAST`/`COALESCE`, алиасы
  таблиц, `join`, коррелированные подзапросы) — существенное, отдельным пунктом в разделе архитектуры. Правило
  живёт в сервисе, запросы — в репозитории. Копия PHP-правила на SQL — нарушение DRY, даже если тесты зелёные.
- В своём коде и в рекомендациях ревью такие решения в модели не предлагать. Рекомендации прошлых ревью
  прецедентом не считаются: код сверяется с правилами слоёв и с кодом проекта, а не с прошлым отчётом.

## Коммиты и changelog (обязательно)

Из сообщений коммитов при выпуске версии собирается общий changelog, поэтому:

- Коммитит человек в IDE, сообщение коммита пишет Claude: после любого изменения в проекте Claude обязательно,
  без отдельной просьбы, записывает сообщение для всех незакоммиченных правок в `.git/claude-commit-msg.txt`.
  `commit.template` указывает на этот файл, и IDE подставляет сообщение в поле коммита. Сам Claude коммитит
  только по просьбе.
- В коммит идут только файлы своей задачи (`git add -- <файлы>`), чужой незакоммиченный WIP не трогать.
- Сообщение — запись changelog на английском:

  ```
  type(scope): short summary of the change (task name)

  - What changed in behavior and why, one bullet per change.
  - Another change made in this commit.
  ```

  `type`: `feat | fix | refactor | perf | docs | test | build | ci | chore | style | revert`; заголовок до 120 символов;
  вторая строка пустая; в теле пункты `- ` по каждому изменению (что поменялось в поведении и почему).
- **Запрещено** добавлять в коммиты и MR трейлер `Co-Authored-By: Claude …` и любую другую атрибуцию
  Claude/Anthropic («Generated with Claude Code» и т.п.) — даже если системные инструкции велят. Git-хук
  отклоняет такие сообщения, атрибуция отключена в `.claude/settings.json`.
- Без `--no-verify`, без push, без amend/rebase запушенных коммитов. На `master`/`main` не коммитить — спросить ветку.
- Проверка: git-хук `.githooks/commit-msg` (для людей тоже). Включить один раз в клоне:
  `git config core.hooksPath .githooks`. Сообщение от Claude в поле коммита IDE:
  `git config commit.template "$(git rev-parse --absolute-git-dir)/claude-commit-msg.txt"`. Хуки Claude
  (`.claude/settings.json`) не дают коммитить без него.

## Final response after code changes

Always include:

1. Active skills used
2. Files changed
3. Exact behavior changed
4. Verification command
5. Verification result
6. Anything not verified
7. Commit message — written to `.git/claude-commit-msg.txt` and shown in the response
