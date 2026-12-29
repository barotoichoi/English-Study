# CSV data files

`words_en.csv`, `words_zh.csv`, and `structures.csv` are the editable UTF-8 catalog files. Each file has a header row and maps to its own MySQL table.

Both language files contain the same 1,010-entry catalog, split into English–Vietnamese fields in `words_en.csv` and Chinese–Pinyin–Vietnamese fields in `words_zh.csv`. The entries cover 21 themed categories and a general category. The 1,000 added translations use the [vocabulary-flashcard-dataset](https://github.com/dnizfor/vocabulary-flashcard-dataset), licensed under MIT; its repository notes the translations were AI-generated and may contain errors. Pinyin and study-example sentences were generated for this app. The MIT notice is kept in `VOCABULARY-LICENSE.txt`.

`users`, `learned_words_en`, and `learned_words_zh` are private/user-generated records and remain only in MySQL. After editing a CSV, run `C:\xampp\php\php.exe database\sync.php sync` from the project folder to import changes and refresh the CSV from the database.
