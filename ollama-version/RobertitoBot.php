<?php
require '../vendor/autoload.php';

use NeuronAI\Chat\Messages\UserMessage;
use NeuronAI\Providers\AIProviderInterface;
use NeuronAI\Providers\Ollama\Ollama;
use NeuronAI\RAG\DataLoader\FileDataLoader;
use NeuronAI\RAG\Embeddings\EmbeddingsProviderInterface;
use NeuronAI\RAG\Embeddings\OllamaEmbeddingsProvider;
use NeuronAI\RAG\RAG;
use NeuronAI\RAG\VectorStore\FileVectorStore;
use NeuronAI\RAG\VectorStore\VectorStoreInterface;

class RobertitoBot extends RAG
{
    protected function provider(): AIProviderInterface
    {
        return new Ollama(
            url: 'http://localhost:11434/api',
            model: 'llama3.2:latest',
        );
    }
    
    public function instructions(): string
    {
        return "You are an AI assistant specialized in Laravel. Use the provided documentation to answer questions accurately. If the information is not in the documentation, say so.";
    }
    
    protected function embeddings(): EmbeddingsProviderInterface
    {
        return new OllamaEmbeddingsProvider(
            url: 'http://localhost:11434/api',
            model: 'nomic-embed-text',   //model for creating text embeddings 
        );
    }
    
    protected function vectorStore(): VectorStoreInterface
{
    return new FileVectorStore(
        directory: __DIR__ . '/..',
        name: "laravel-doc",
        ext: ".store",
        topK: 3
    );
}
}