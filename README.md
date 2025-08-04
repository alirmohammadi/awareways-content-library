# 🧠 Awareways Content Library

A **modular Symfony API** designed for managing quizzes, questions, categories, tags, and client assignments — built with clean architecture principles: **DTOs**, **service layers**, and **validators** for business logic.

---

## 🗂️ Project Structure

| Path | Purpose |
|------|---------|
| `src/Controller/` | API controllers for each domain |
| `src/Entity/` | Doctrine entities (data models) |
| `src/Dto/` | Request/Response DTOs per controller method |
| `src/Service/` | Business logic orchestration |
| `src/Validator/` | Custom validators for DTOs and rules |
| `src/Repository/` | Custom Doctrine queries |

---

## 📦 Main Entities

### 📘 Quiz
A collection of questions with versioning, publishing, and client assignments.

**Fields:** `id`, `title`, `description`, `version`, `isPublished`, `timeLimit`, `passingScore`, `changeLog`, `parentVersion`, `childVersions`, `questions`, `clientQuizzes`  
**Key Methods:**
- `createNewVersion(type, description)`
- `addQuestion(question)`
- `removeQuestion(question)`

---

### ❓ Question
Supports various question types: multiple choice, single choice, true/false, drag & drop.

**Fields:** `id`, `text`, `type`, `options`, `correctAnswer`, `explanation`, `difficulty`, `category`, `tags`, `quizzes`, `position`  
**Key Methods:**
- `addTag(tag)`
- `removeTag(tag)`

---

### 🗂️ Category
Logical grouping for questions.

**Fields:** `id`, `name`, `description`, `questions`  
**Key Methods:**
- `addQuestion(question)`
- `removeQuestion(question)`

---

### 🏷️ Tag
Labels for filtering and categorization.

**Fields:** `id`, `name`, `questions`  
**Key Methods:**
- `addQuestion(question)`
- `removeQuestion(question)`

---

### 👤 Client
Represents users or organizations assigned quizzes.

**Fields:** `id`, `name`, `email`, `company`, `phone`, `notes`, `createdAt`, `clientQuizzes`  
**Key Methods:**
- `addClientQuiz(clientQuiz)`
- `removeClientQuiz(clientQuiz)`

---

### 📝 ClientQuiz
Tracks quiz progress for a client, including score, status, and deadlines.

---

## 🔧 Controller Endpoints

Each controller method uses a **Request DTO** for input and a **Response DTO** for output.  
Validation is handled via dedicated validator classes in `src/Validator`.

### 📘 QuizController
- `index` — List all quizzes (with filters)
- `new` — Create a quiz
- `show` — Get quiz details
- `edit` — Update a quiz
- `delete` — Remove a quiz
- `manageQuestions` — List assignable questions
- `addQuestion`, `removeQuestion` — Modify quiz contents
- `reorderQuestions` — Change question order
- `publish`, `unpublish` — Change quiz status
- `newVersion`, `history` — Version control
- `assignToClient` — Assign a quiz to a client

---

### ❓ QuestionController
- `index` — List & filter questions
- `new`, `show`, `edit`, `delete`
- `manageTags` — Update tags
- `setCategory` — Assign a category
- `getTypeStats` — Return question stats

---

### 🗂️ CategoryController
- `index`, `new`, `show`, `edit`, `delete`

---

### 🏷️ TagController
- `index`, `new`, `show`, `edit`, `delete`

---

### 👤 ClientController
- `index`, `new`, `show`, `edit`, `delete`
- `quizzes` — List assigned quizzes

---

## ✅ Validation Flow

- All request DTOs include a `validate()` method
- Validators enforce:
  - Required fields
  - Data format/range
  - Business-specific rules
- All logic is separated from controllers into `src/Validator/`

---

## 📦 DTOs

| Type | Responsibility |
|------|----------------|
| **Request DTOs** | Parse incoming request data, validate it |
| **Response DTOs** | Shape response data from entity objects |

---

## 🧱 Extending the API

To add or update features:

1. Create a Request/Response DTO under `src/Dto/`
2. Implement validation in `src/Validator/`
3. Add logic to the appropriate service
4. Keep controller methods **under 30 lines** and orchestration-only

---

## 🛠️ Development

- ✅ Symfony 6+
- ✅ PHP 8.1+
- ✅ Doctrine ORM
- Optional: Symfony CLI

---

## 🚀 Getting Started

### 1. Install Dependencies

```bash
composer install
```

### 2. Configure Environment

```bash
cp .env .env.local
# Edit DB credentials in .env.local
```

### 3. Run Migrations

```bash
php bin/console doctrine:migrations:migrate
```

### 4. Load Sample Data

```bash
php bin/console doctrine:fixtures:load
```

### 5. Start Server

```bash
symfony server:start
# OR
php -S 127.0.0.1:8000 -t public
```

---

## 🧪 API Testing

- A Postman collection is available in `postman_collection.json`
- Import it into Postman to try all endpoints quickly

---

## 📄 License

**MIT License**