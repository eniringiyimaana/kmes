<?php
// Prevent directory listing on servers that ignore .htaccess (e.g. php -S).
http_response_code(404);
exit('Not found');
