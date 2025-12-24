# RAG System – Database & Document Question Answering (PHP)

This project is a **Retrieval-Augmented Generation (RAG) system** built in **PHP**, capable of answering natural language questions using **both structured databases and unstructured documents** such as PDF, DOCX, and text files.

The system is designed to simulate **enterprise knowledge assistants**, enabling intelligent query handling over internal data sources.

> ⚠️ **Note:**  
> The complete and latest implementation of this project is available on the **`master` branch**.

---

## 🚀 Key Features

- Natural language question answering over **connected databases**
- Document-based Q&A for uploaded files (PDF, DOCX, TXT)
- **RAG architecture** for accurate, context-aware responses
- Support for multiple LLM backends:
  - Local models via **Ollama**
  - **GLM-4** for improved accessibility
  - Experimental OpenAI/Gemini integrations
- Modular PHP architecture for easy extension
- Designed with real-world, client-side use cases in mind

---

## 🧠 System Architecture (High-Level)

1. **User Query**  
2. **Query Routing**
   - Database retrieval (schema-aware)
   - Document retrieval (embedding-based)
3. **Context Construction**
4. **LLM Response Generation**
5. **Validated Answer Output**

Generated artifacts such as embeddings and vector stores are **intentionally excluded from version control** and are regenerated during ingestion.

---

## 🛠️ Tech Stack

- **Language:** PHP  
- **AI / GenAI:** Retrieval-Augmented Generation (RAG), LLMs  
- **LLM Backends:** Ollama, GLM-4  
- **Database:** MySQL  
- **Document Processing:** PDF, DOCX, TXT ingestion  
- **Tools:** Composer, cURL  

---

## 📁 Project Structure (Simplified)

php-rag-system/
│── glm-hg-rag/ # Core RAG implementation
│── glm-version/ # GLM-based implementation
│── ollama-version/ # Ollama local LLM integration
│── openai-version/ # Experimental OpenAI/Gemini setup
│── php-rag-sys/ # Simplified RAG system
│── index.php
│── ingest.php
│── composer.json
│── README.md



---

## ⚙️ Setup & Usage (High-Level)

1. Clone the repository
2. Install dependencies:
   ```bash
   composer install

   Configure database credentials in the config files

3.Ingest documents or database schema using provided ingestion scripts

4.Run the application using a local PHP server (e.g., XAMPP)

5.Generated files such as embeddings, vector stores, logs, and uploaded documents are excluded via .gitignore.

👩‍💻 Author

Gayatri Dhande

AI & Software Engineering Enthusiast
Built as part of a real-world internship project
Sole developer responsible for system design and implementation
GitHub: https://github.com/GayatriDhande29
LinkedIn: https://www.linkedin.com/in/gayatri-dhande-wd/
