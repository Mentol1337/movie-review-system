# Movie Review System

## Опис
Система для управління фільмами, відгуками та оцінками.

## База даних

### Таблиця users
- user_id: INT
- name: VARCHAR
- email: VARCHAR
- password: VARCHAR
- role: VARCHAR
- registration_date: DATE

### Таблиця genres
- genre_id: INT
- genre_name: VARCHAR

### Таблиця movies
- movie_id: INT
- title: VARCHAR
- release_year: INT
- description: TEXT
- country: VARCHAR
- genre_id: INT
- average_rating: DECIMAL

### Таблиця reviews
- review_id: INT
- user_id: INT
- movie_id: INT
- review_text: TEXT
- review_date: DATE
- status: VARCHAR

### Таблиця ratings
- rating_id: INT
- user_id: INT
- movie_id: INT
- rating_value: INT
