<?php
/**
 * AI Suggestion Module for Document Analysis
 * This module provides basic text analysis capabilities for document suggestions
 */

class AISuggestionEngine {
    
    /**
     * Analyze document text and provide suggestions
     * @param string $text The document text to analyze
     * @return array Suggestions for improvement
     */
    public static function analyzeDocument($text) {
        $suggestions = [];
        
        // Check for basic grammar issues
        $suggestions = array_merge($suggestions, self::checkGrammar($text));
        
        // Check for formatting issues
        $suggestions = array_merge($suggestions, self::checkFormatting($text));
        
        // Check for clarity and structure
        $suggestions = array_merge($suggestions, self::checkClarity($text));
        
        return $suggestions;
    }
    
    /**
     * Check for basic grammar issues
     */
    private static function checkGrammar($text) {
        $suggestions = [];
        
        // Check for sentences starting with lowercase
        if (preg_match_all('/[.!?]\s*[a-z]/', $text, $matches)) {
            $suggestions[] = "Found sentences that start with lowercase letters. Consider capitalizing the first letter after punctuation.";
        }
        
        // Check for multiple spaces
        if (preg_match_all('/\s{2,}/', $text, $matches)) {
            $suggestions[] = "Found multiple consecutive spaces. Consider using a single space for better readability.";
        }
        
        // Check for repeated words
        if (preg_match_all('/\b(\w+)\s+\1\b/i', $text, $matches)) {
            $suggestions[] = "Found repeated words. Please review and correct any unintentional repetitions.";
        }
        
        return $suggestions;
    }
    
    /**
     * Check for formatting issues
     */
    private static function checkFormatting($text) {
        $suggestions = [];
        
        // Check for very long paragraphs
        $paragraphs = explode("\n", $text);
        foreach ($paragraphs as $paragraph) {
            if (strlen($paragraph) > 500) {
                $suggestions[] = "Found very long paragraphs. Consider breaking them into smaller sections for better readability.";
                break;
            }
        }
        
        // Check for inconsistent punctuation
        if (preg_match_all('/[.!?]{2,}/', $text, $matches)) {
            $suggestions[] = "Found multiple consecutive punctuation marks. Please review and correct punctuation.";
        }
        
        return $suggestions;
    }
    
    /**
     * Check for clarity and structure
     */
    private static function checkClarity($text) {
        $suggestions = [];
        
        // Check for passive voice (simplified check)
        if (preg_match_all('/\b(is|are|was|were|being|been|have|has|had|do|does|did)\s+\w*ed\b/i', $text, $matches)) {
            $suggestions[] = "Consider using active voice instead of passive voice for clearer communication.";
        }
        
        // Check for overly complex sentences
        $sentences = preg_split('/[.!?]+/', $text);
        foreach ($sentences as $sentence) {
            if (str_word_count($sentence) > 25) {
                $suggestions[] = "Found overly complex sentences. Consider breaking them into shorter, clearer sentences.";
                break;
            }
        }
        
        return $suggestions;
    }
    
    /**
     * Get document statistics
     */
    public static function getDocumentStats($text) {
        return [
            'word_count' => str_word_count($text),
            'character_count' => strlen($text),
            'sentence_count' => preg_match_all('/[.!?]+/', $text),
            'paragraph_count' => substr_count($text, "\n") + 1
        ];
    }
}

// Example usage:
// $text = "This is a sample document text. it contains some issues.  multiple spaces   here.";
// $suggestions = AISuggestionEngine::analyzeDocument($text);
// $stats = AISuggestionEngine::getDocumentStats($text);
?>