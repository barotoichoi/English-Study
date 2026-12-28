# CSV data files

`words.csv` and `structures.csv` are the editable UTF-8 catalog files. Each file has a header row and is read by the app's CSV seed/sync code.

`words.csv` now has 1,010 unique entries: the original 10 plus 1,000 added vocabulary items across 21 themed categories and a general category. The 1,000 additions use translations from the [vocabulary-flashcard-dataset](https://github.com/dnizfor/vocabulary-flashcard-dataset), licensed under MIT; its repository notes the translations were AI-generated and may contain errors. Pinyin and study-example sentences were generated for this app. The MIT notice is kept in `VOCABULARY-LICENSE.txt`.

`users` and `learned_words` are private/user-generated records and remain only in MySQL. After editing a CSV, run `C:\xampp\php\php.exe database\sync.php sync` from the project folder to import changes and refresh the CSV from the database.
