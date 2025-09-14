## API: Content Suggestions

This app exposes a JSON endpoint to generate content ideas for a topic.
- Route: `POST /api/suggestions`
- Body (JSON): `{ "prompt": "sports", "count": 5, "provider": "openai|gemini" }`
- Returns: `{ topic, count, provider, suggestions: string[] }`

Validation:
- `prompt`: required string, 2–200 chars
- `count`: optional int, 3–5
- `provider`: optional enum `static|openai|gemini`

Configuration (optional environment variables):
- `SUGGESTION_PROVIDER=openai` (default `openai`)
- `OPENAI_API_KEY=sk-...` and `OPENAI_MODEL=gpt-4o-mini`
- `GEMINI_API_KEY=...` and `GEMINI_MODEL=gemini-1.5-flash`

## Setup

1.  **Clone the repository:**
2.  **Install dependencies:**

    ```bash
    composer install
    ```

3.  **Configure the environment:**

    -   Copy the `.env.example` file to a new file named `.env`:

        ```bash
        cp .env.example .env
        ```

    -   Update the `.env` file with your specific configurations, such as database credentials and API keys.

4.  **Generate an application key:**

    ```bash
    php artisan key:generate
    ```

5.  **Run the application:**

    ```bash
    php artisan serve
    ```
