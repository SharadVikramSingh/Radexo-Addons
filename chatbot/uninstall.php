<?php

// answers and questions stay in the database, so nothing gets lost by accident (see README)
rex_file::delete(rex_path::addonData('chatbot', 'ai_key.php'));
