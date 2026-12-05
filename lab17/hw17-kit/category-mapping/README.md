# category-mapping (M33)

ai-service always answers with the four standard categories `design`, `code`, `test`, `docs`. The mapping to YOUR project happens AFTER the prediction, in Laravel (the AI contract does not change).

Choose one option and write it in `docs/contributions.md`:

- Option A: map the predicted category into an existing field of your project (edit `mapping.json`, e.g. `"code": "backend"`).
- Option B: let the AI suggest and let the user pick the value in a new nullable "category / tag" column. `migration-template.php.stub` adds that column (copy it to `database/migrations/`, rename it with a date prefix, run `php artisan migrate`).

Not required: changing the schema of the whole project.
