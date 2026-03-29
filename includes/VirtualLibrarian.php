<?php
/**
 * OSTSC Library - Virtual Librarian Chatbot
 * Rule-based conversational AI for library assistance
 */

class VirtualLibrarian {
    private $db;
    private $base_url;
    private $conversations = [];
    
    public function __construct() {
        $this->db = Database::getInstance();
        $this->base_url = defined('SITE_URL') ? rtrim(SITE_URL, '/') : 'http://localhost/ostsc';
    }
    
    /**
     * Process user message and generate response
     */
    public function chat($message, $user_id = null, $session_id = null) {
        $message = trim(strtolower($message));
        if (empty($message)) {
            return ['reply' => "Hello! I'm your virtual librarian. How can I help you today?", 'type' => 'greeting'];
        }
        
        // Greetings
        if ($this->matches($message, ['hello', 'hi', 'hey', 'greetings', 'good morning', 'good afternoon', 'good evening'])) {
            return $this->greeting();
        }
        
        // Search for books
        if ($this->matches($message, ['search', 'find', 'look for', 'looking for', 'want', 'need', 'where can i find'])) {
            return $this->searchBooks($message);
        }
        
        // Book recommendations
        if ($this->matches($message, ['recommend', 'suggest', 'suggestion', 'what should i read', 'what do you recommend', 'i want to read'])) {
            return $this->recommend($message, $user_id);
        }
        
        // Check availability
        if ($this->matches($message, ['available', 'in stock', 'can i borrow', 'is it here'])) {
            return $this->checkAvailability($message);
        }
        
        // Library hours
        if ($this->matches($message, ['hours', 'open', 'closing', 'when are you open'])) {
            return $this->libraryHours();
        }
        
        // Location / directions
        if ($this->matches($message, ['where', 'location', 'address', 'directions', 'how to get'])) {
            return $this->location();
        }
        
        // Borrowing rules
        if ($this->matches($message, ['borrow', 'loan', 'how many books', 'duration', 'renew'])) {
            return $this->borrowingRules();
        }
        
        // My account / loans
        if ($this->matches($message, ['my account', 'my loans', 'my books', 'what do i have'])) {
            return $this->myLoans($user_id);
        }
        
        // Overdue / fines
        if ($this->matches($message, ['overdue', 'fine', 'late', 'return'])) {
            return $this->overdueInfo($user_id);
        }
        
        // New arrivals
        if ($this->matches($message, ['new', 'new arrivals', 'new books', 'recent'])) {
            return $this->newArrivals();
        }
        
        // Popular books
        if ($this->matches($message, ['popular', 'most borrowed', 'trending'])) {
            return $this->popularBooks();
        }
        
        // Categories / browse
        if ($this->matches($message, ['categories', 'browse', 'sections', 'where are'])) {
            return $this->categories();
        }
        
        // Digital resources
        if ($this->matches($message, ['digital', 'ebook', 'e-book', 'online', 'download'])) {
            return $this->digitalResources();
        }
        
        // Events
        if ($this->matches($message, ['event', 'workshop', 'seminar', 'meeting', 'calendar'])) {
            return $this->events();
        }
        
        // Study rooms
        if ($this->matches($message, ['study room', 'room', 'reservation', 'book room'])) {
            return $this->studyRooms();
        }
        
        // Contact / help
        if ($this->matches($message, ['help', 'contact', 'phone', 'email', 'support'])) {
            return $this->contact();
        }
        
        // Thanks / goodbye
        if ($this->matches($message, ['thank', 'thanks', 'bye', 'goodbye', 'see you'])) {
            return ['reply' => "You're welcome! Feel free to ask if you need anything else. Happy reading! 📚", 'type' => 'farewell'];
        }
        
        // Unknown - suggest common commands
        return $this->unknown();
    }
    
    /**
     * Check if message matches patterns
     */
    private function matches($message, $patterns) {
        foreach ($patterns as $pattern) {
            if (strpos($message, $pattern) !== false) {
                return true;
            }
        }
        return false;
    }
    
    /**
     * Greeting response
     */
    private function greeting() {
        $greetings = [
            "Hello! 👋 Welcome to OSTSC Library. I can help you find books, check availability, or answer questions about our services.",
            "Hi there! 📚 I'm your virtual librarian. Ask me about books, borrowing, or anything else about the library!",
            "Welcome! I can help you search our catalog, get recommendations, or learn about our services. What would you like to know?"
        ];
        return ['reply' => $greetings[array_rand($greetings)], 'type' => 'greeting'];
    }
    
    /**
     * Search books based on query
     */
    private function searchBooks($message) {
        // Extract search terms (remove common words)
        $stopWords = ['i', 'a', 'an', 'the', 'to', 'is', 'are', 'find', 'search', 'look', 'for', 'want', 'need', 'book', 'books', 'me'];
        $words = explode(' ', preg_replace('/[^a-zA-Z\s]/', '', $message));
        $terms = array_filter($words, function($w) use ($stopWords) {
            return strlen($w) > 2 && !in_array(strtolower($w), $stopWords);
        });
        
        if (empty($terms)) {
            return ['reply' => "What specific book or topic are you looking for? Try saying something like 'search for Python programming books'", 'type' => 'search'];
        }
        
        $searchTerm = implode(' ', $terms);
        $books = $this->db->fetchAll("
            SELECT b.id, b.title, b.author, b.isbn, c.name as category,
                (SELECT COUNT(*) FROM items WHERE book_id = b.id AND status = 'available') as available
            FROM books b
            LEFT JOIN categories c ON b.category_id = c.id
            WHERE b.opac_visible = 1 AND b.withdrawn = 0
            AND (b.title LIKE ? OR b.author LIKE ? OR b.isbn LIKE ?)
            LIMIT 5
        ", ["%{$searchTerm}%", "%{$searchTerm}%", "%{$searchTerm}%"]);
        
        if (empty($books)) {
            return [
                'reply' => "I couldn't find books matching '{$searchTerm}'. Try different keywords or browse our categories.",
                'type' => 'search',
                'suggestion' => 'browse'
            ];
        }
        
        $response = "I found some books matching '{$searchTerm}':\n\n";
        foreach ($books as $book) {
            $available = $book['available'] > 0 ? "✅ Available" : "❌ Not available";
            $response .= "📖 **{$book['title']}** by {$book['author']}\n   {$available} | [View Details]({$this->base_url}/opac-detail.php?id={$book['id']})\n\n";
        }
        $response .= "[View all results]({$this->base_url}/opac.php?search=" . urlencode($searchTerm) . ")";
        
        return ['reply' => $response, 'type' => 'search', 'books' => $books];
    }
    
    /**
     * Recommend books
     */
    private function recommend($message, $user_id) {
        // Check for specific genres/topics
        $genreMap = [
            'fiction' => ['novel', 'story', 'literature'],
            'science' => ['science', 'physics', 'chemistry', 'biology'],
            'technology' => ['programming', 'computer', 'software', 'technology', 'python', 'java'],
            'history' => ['history', 'historical'],
            'business' => ['business', 'management', 'economics'],
            'children' => ['children', 'kids', 'young']
        ];
        
        $topic = null;
        foreach ($genreMap as $genre => $keywords) {
            if ($this->matches($message, $keywords)) {
                $topic = $genre;
                break;
            }
        }
        
        if ($topic) {
            $books = $this->db->fetchAll("
                SELECT b.id, b.title, b.author, c.name as category,
                    COALESCE(b.average_rating, 0) as rating,
                    (SELECT COUNT(*) FROM items WHERE book_id = b.id AND status = 'available') as available
                FROM books b
                LEFT JOIN categories c ON b.category_id = c.id
                WHERE b.opac_visible = 1 AND b.withdrawn = 0
                AND c.name LIKE ?
                ORDER BY rating DESC, b.created_at DESC
                LIMIT 4
            ", ["%{$topic}%"]);
            
            if (empty($books)) {
                $books = $this->db->fetchAll("
                    SELECT b.id, b.title, b.author, c.name as category,
                        COALESCE(b.average_rating, 0) as rating,
                        (SELECT COUNT(*) FROM items WHERE book_id = b.id AND status = 'available') as available
                    FROM books b
                    LEFT JOIN categories c ON b.category_id = c.id
                    WHERE b.opac_visible = 1 AND b.withdrawn = 0
                    ORDER BY rating DESC, b.is_new_arrival DESC
                    LIMIT 4
                ");
            }
        } else {
            // Get popular/high-rated books
            $books = $this->db->fetchAll("
                SELECT b.id, b.title, b.author, c.name as category,
                    COALESCE(b.average_rating, 0) as rating,
                    (SELECT COUNT(*) FROM items WHERE book_id = b.id AND status = 'available') as available
                FROM books b
                LEFT JOIN categories c ON b.category_id = c.id
                WHERE b.opac_visible = 1 AND b.withdrawn = 0
                AND (SELECT COUNT(*) FROM items WHERE book_id = b.id AND status = 'available') > 0
                ORDER BY rating DESC, b.is_featured DESC
                LIMIT 4
            ");
        }
        
        $response = "📚 Here are my recommendations:\n\n";
        foreach ($books as $book) {
            $stars = str_repeat('⭐', min(5, round($book['rating'])));
            $response .= "**{$book['title']}** by {$book['author']}\n   {$stars} | {$book['category']}\n   [View]({$this->base_url}/opac-detail.php?id={$book['id']})\n\n";
        }
        
        return ['reply' => $response, 'type' => 'recommendation', 'books' => $books];
    }
    
    /**
     * Check book availability
     */
    private function checkAvailability($message) {
        $response = "To check if a specific book is available, please tell me the book title or ISBN. For example:\n\n";
        $response .= "• 'Is 'Clean Code' available?'\n";
        $response .= "• 'Check availability of 9780132350884'\n\n";
        $response .= "Or [search our catalog]({$this->base_url}/opac.php) for real-time availability.";
        
        return ['reply' => $response, 'type' => 'availability'];
    }
    
    /**
     * Library hours
     */
    private function libraryHours() {
        $hours = $this->db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'library_hours'");
        $hours = $hours ? $hours['setting_value'] : 'Monday - Friday: 8:00 AM - 8:00 PM\nSaturday: 9:00 AM - 5:00 PM\nSunday: Closed';
        
        return [
            'reply' => "🕐 **Library Hours**\n\n{$hours}\n\n*Hours may vary during holidays. Contact us for updates.",
            'type' => 'info'
        ];
    }
    
    /**
     * Location info
     */
    private function location() {
        $address = $this->db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'library_address'");
        $address = $address ? $address['setting_value'] : "Oromia Science Cafe\nFinfinne, Oromia, Ethiopia";
        
        return [
            'reply' => "📍 **Our Location**\n\n{$address}\n\n[Get Directions](https://maps.google.com/?q=ostsc+library+finfinne)",
            'type' => 'info'
        ];
    }
    
    /**
     * Borrowing rules
     */
    private function borrowingRules() {
        $max_books = $this->db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'max_books_per_member'");
        $loan_duration = $this->db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'loan_duration_days'");
        $max_renewals = $this->db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = 'max_renewal_count'");
        
        $max_books = $max_books ? $max_books['setting_value'] : 5;
        $loan_duration = $loan_duration ? $loan_duration['setting_value'] : 14;
        $max_renewals = $max_renewals ? $max_renewals['setting_value'] : 2;
        
        return [
            'reply' => "📋 **Borrowing Rules**\n\n" .
                       "• Maximum {$max_books} books at a time\n" .
                       "• Loan period: {$loan_duration} days\n" .
                       "• Renew up to {$max_renewals} times (if not reserved)\n" .
                       "• Overdue fines: 5 ETB per day\n\n" .
                       "[Learn more]({$this->base_url}/help.php)",
            'type' => 'info'
        ];
    }
    
    /**
     * User's current loans
     */
    private function myLoans($user_id) {
        if (!$user_id) {
            return [
                'reply' => "Please [login]({$this->base_url}/login.php) to view your borrowed books, or [register]({$this->base_url}/register.php) if you don't have an account.",
                'type' => 'auth'
            ];
        }
        
        $loans = $this->db->fetchAll("
            SELECT l.*, b.title, b.author, i.barcode
            FROM loans l
            JOIN items i ON l.item_id = i.id
            JOIN books b ON i.book_id = b.id
            WHERE l.user_id = ? AND l.status = 'active'
            ORDER BY l.due_date ASC
        ", [$user_id]);
        
        if (empty($loans)) {
            return ['reply' => "You have no books currently borrowed. [Browse our catalog]({$this->base_url}/opac.php) to find something to read!", 'type' => 'loans'];
        }
        
        $response = "📚 **Your Borrowed Books** (" . count($loans) . "):\n\n";
        foreach ($loans as $loan) {
            $due = date('M d', strtotime($loan['due_date']));
            $today = new DateTime();
            $due_date = new DateTime($loan['due_date']);
            $days_left = $today->diff($due_date)->days;
            
            if ($today > $due_date) {
                $status = "⚠️ OVERDUE by " . abs($today->diff($due_date)->days) . " days";
            } elseif ($days_left <= 3) {
                $status = "⏰ Due in {$days_left} days";
            } else {
                $status = "✓ Due {$due}";
            }
            
            $response .= "• **{$loan['title']}** by {$loan['author']}\n  {$status}\n\n";
        }
        
        return ['reply' => $response, 'type' => 'loans'];
    }
    
    /**
     * Overdue information
     */
    private function overdueInfo($user_id) {
        if (!$user_id) {
            return ['reply' => "Please login to check your account for overdue books.", 'type' => 'auth'];
        }
        
        $overdue = $this->db->fetchAll("
            SELECT l.*, b.title, b.author
            FROM loans l
            JOIN items i ON l.item_id = i.id
            JOIN books b ON i.book_id = b.id
            WHERE l.user_id = ? AND l.status = 'overdue'
        ", [$user_id]);
        
        if (empty($overdue)) {
            return ['reply' => "✅ Great news! You have no overdue books.", 'type' => 'overdue'];
        }
        
        $total_fine = 0;
        $response = "⚠️ **Overdue Books**\n\n";
        foreach ($overdue as $loan) {
            $days = abs((new DateTime())->diff(new DateTime($loan['due_date']))->days);
            $fine = $days * 5;
            $total_fine += $fine;
            $response .= "• **{$loan['title']}** - {$days} days overdue\n  Fine: {$fine} ETB\n\n";
        }
        $response .= "**Total outstanding:** {$total_fine} ETB\n\nPlease return these books or contact us to arrange payment.";
        
        return ['reply' => $response, 'type' => 'overdue'];
    }
    
    /**
     * New arrivals
     */
    private function newArrivals() {
        $books = $this->db->fetchAll("
            SELECT b.id, b.title, b.author, b.created_at
            FROM books b
            WHERE b.is_new_arrival = 1 AND b.opac_visible = 1
            ORDER BY b.created_at DESC
            LIMIT 5
        ");
        
        $response = "✨ **New Arrivals**\n\n";
        foreach ($books as $book) {
            $date = date('M d, Y', strtotime($book['created_at']));
            $response .= "📖 **{$book['title']}** by {$book['author']}\n   Added: {$date}\n\n";
        }
        $response .= "[View all new arrivals]({$this->base_url}/opac.php?filter=new)";
        
        return ['reply' => $response, 'type' => 'new_arrivals', 'books' => $books];
    }
    
    /**
     * Popular books
     */
    private function popularBooks() {
        $books = $this->db->fetchAll("
            SELECT b.id, b.title, b.author, COUNT(l.id) as borrows
            FROM books b
            JOIN items i ON b.id = i.book_id
            JOIN loans l ON i.id = l.item_id
            WHERE b.opac_visible = 1 AND l.loan_date >= DATE_SUB(NOW(), INTERVAL 90 DAY)
            GROUP BY b.id
            ORDER BY borrows DESC
            LIMIT 5
        ");
        
        if (empty($books)) {
            $books = $this->db->fetchAll("
                SELECT b.id, b.title, b.author
                FROM books b
                WHERE b.opac_visible = 1
                ORDER BY b.average_rating DESC
                LIMIT 5
            ");
            $response = "⭐ **Popular Books** (by rating):\n\n";
        } else {
            $response = "🔥 **Popular Books** (this month):\n\n";
        }
        
        foreach ($books as $book) {
            $response .= "📖 **{$book['title']}** by {$book['author']}\n   [View]({$this->base_url}/opac-detail.php?id={$book['id']})\n\n";
        }
        
        return ['reply' => $response, 'type' => 'popular', 'books' => $books];
    }
    
    /**
     * Categories
     */
    private function categories() {
        $categories = $this->db->fetchAll("
            SELECT c.id, c.name, COUNT(b.id) as book_count
            FROM categories c
            LEFT JOIN books b ON c.id = b.category_id AND b.opac_visible = 1
            GROUP BY c.id
            HAVING book_count > 0
            ORDER BY book_count DESC
            LIMIT 10
        ");
        
        $response = "📚 **Our Collections**\n\n";
        foreach ($categories as $cat) {
            $response .= "• **{$cat['name']}** ({$cat['book_count']} books)\n";
        }
        $response .= "\n[Browse all categories]({$this->base_url}/browse.php)";
        
        return ['reply' => $response, 'type' => 'categories'];
    }
    
    /**
     * Digital resources
     */
    private function digitalResources() {
        $digital = $this->db->fetchOne("SELECT COUNT(*) as count FROM documents WHERE status = 'active'");
        
        $response = "💻 **Digital Resources**\n\n";
        $response .= "• {$digital['count']} documents available\n";
        $response .= "• E-books and research papers\n";
        $response .= "• [Browse digital collections]({$this->base_url}/digital-collections.php)\n\n";
        $response .= "Access requires library membership. Login to download.";
        
        return ['reply' => $response, 'type' => 'digital'];
    }
    
    /**
     * Events
     */
    private function events() {
        $events = $this->db->fetchAll("
            SELECT id, title, event_date, start_time
            FROM events
            WHERE event_date >= CURDATE()
            ORDER BY event_date ASC
            LIMIT 3
        ");
        
        if (empty($events)) {
            return ['reply' => "No upcoming events scheduled. Check back soon! [View all events]({$this->base_url}/events.php)", 'type' => 'events'];
        }
        
        $response = "📅 **Upcoming Events**\n\n";
        foreach ($events as $event) {
            $date = date('M d', strtotime($event['event_date']));
            $response .= "• **{$event['title']}** - {$date} at {$event['start_time']}\n";
        }
        $response .= "\n[View all events]({$this->base_url}/events.php)";
        
        return ['reply' => $response, 'type' => 'events'];
    }
    
    /**
     * Study rooms
     */
    private function studyRooms() {
        $rooms = $this->db->fetchAll("SELECT name, capacity, amenities FROM rooms WHERE is_active = 1 LIMIT 4");
        
        $response = "🏠 **Study Rooms**\n\n";
        foreach ($rooms as $room) {
            $response .= "• **{$room['name']}** - Capacity: {$room['capacity']}\n   {$room['amenities']}\n";
        }
        $response .= "\n[Book a room]({$this->base_url}/rooms.php)";
        
        return ['reply' => $response, 'type' => 'rooms'];
    }
    
    /**
     * Contact info
     */
    private function contact() {
        return [
            'reply' => "📞 **Contact Us**\n\n" .
                       "• Email: info@ostsc.org\n" .
                       "• Phone: +251 XX XXX XXXX\n" .
                       "• Visit: [Contact page]({$this->base_url}/help.php)\n\n" .
                       "We're here to help!",
            'type' => 'contact'
        ];
    }
    
    /**
     * Unknown command
     */
    private function unknown() {
        $suggestions = [
            "I'm not sure I understand. Here are some things I can help with:",
            "I didn't catch that. Try asking about:",
            "Let me help you find what you need. Try:"
        ];
        
        $response = $suggestions[array_rand($suggestions)] . "\n\n";
        $response .= "• 'Find books about Python'\n";
        $response .= "• 'What are your hours?'\n";
        $response .= "• 'Recommend a good novel'\n";
        $response .= "• 'Check my borrowed books'\n";
        $response .= "• 'What new books do you have?'\n";
        $response .= "• 'How do I renew a book?'\n\n";
        $response .= "Or [browse our catalog]({$this->base_url}/opac.php) directly!";
        
        return ['reply' => $response, 'type' => 'help'];
    }
}
