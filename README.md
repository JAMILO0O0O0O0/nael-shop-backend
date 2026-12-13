to run this project as php pure project locally you must run:
> php -S localhost:8686
this command will make project run on port 8686
in db.php make connection like this :
define('DB_HOST', 'localhost'); // note: without port wamp
define('DB_NAME', 'if0_43259885_nael_store_db');
define('DB_USER', 'root');
define('DB_PASS', '');

and don't forget to run wamp server and check if database founded on wamp.
note: db backup founded in files with name: if0_43259885_nael_store_db.sql


-------------------------------------------------------------

if you want to deploy this project to infinityfree hosting 
you must open website and goto nael project 
and in folder "backend"
paste all files and folders in this project inside it .
folders: api, config, helpers ...
files: index.php, .htaccess, ....

note:
define('DB_HOST', 'sql307.infinityfree.com'); // e.g. sql123.infinityfree.com
define('DB_NAME', 'if0_43259885_nael_store_db');        // e.g. if0_12345678_maaz
define('DB_USER', 'if0_43259885');             // e.g. if0_12345678
define('DB_PASS', 'xP3xdGFRW8FT');     // the password you set
