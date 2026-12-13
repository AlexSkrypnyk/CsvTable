<p align="center">
  <a href="https://github.com/AlexSkrypnyk/CsvTable" rel="noopener">
  <img width=200px height=200px src="https://placehold.jp/000000/ffffff/200x200.png?text=CsvTable&css=%7B%22border-radius%22%3A%22%20100px%22%7D" alt="CsvTable logo"></a>
</p>

<h1 align="center">PHP class to parse and format CSV content</h1>

<div align="center">

[![GitHub Issues](https://img.shields.io/github/issues/AlexSkrypnyk/CsvTable.svg)](https://github.com/AlexSkrypnyk/CsvTable/issues)
[![GitHub Pull Requests](https://img.shields.io/github/issues-pr/AlexSkrypnyk/CsvTable.svg)](https://github.com/AlexSkrypnyk/CsvTable/pulls)
[![Test PHP](https://github.com/AlexSkrypnyk/CsvTable/actions/workflows/test-php.yml/badge.svg)](https://github.com/AlexSkrypnyk/CsvTable/actions/workflows/test-php.yml)
[![codecov](https://codecov.io/gh/AlexSkrypnyk/CsvTable/graph/badge.svg?token=7WEB1IXBYT)](https://codecov.io/gh/AlexSkrypnyk/CsvTable)
[![OpenSSF Scorecard](https://api.scorecard.dev/projects/github.com/AlexSkrypnyk/CsvTable/badge)](https://scorecard.dev/viewer/?uri=github.com/AlexSkrypnyk/CsvTable)
[![OpenSSF Best Practices](https://www.bestpractices.dev/projects/17615/badge)](https://www.bestpractices.dev/projects/17615)
![GitHub release (latest by date)](https://img.shields.io/github/v/release/AlexSkrypnyk/CsvTable)
![LICENSE](https://img.shields.io/github/license/AlexSkrypnyk/CsvTable)
![Renovate](https://img.shields.io/badge/renovate-enabled-green?logo=renovatebot)

</div>

---

## ✨ Features

- Single-file class to manipulate CSV table.
- Formatters for CSV, text table and Markdown table.
- Support for a custom formatter.
- Column manipulation: reorder, filter, and exclude columns.

## 📋 Requirements

PHP 8.3 or newer. The class uses only the PHP standard library, so `CsvTable.php` can also be dropped into a project that does not use Composer.

## 📦 Installation

The class is `AlexSkrypnyk\CsvTable\CsvTable`. Install it with Composer, or download `CsvTable.php` from a release.

### Composer

```bash
composer require alexskrypnyk/csvtable
```

### Direct download

1. Download `CsvTable.php` from the [releases page](https://github.com/AlexSkrypnyk/CsvTable/releases). Releases after `1.3.0` carry the file. To check that the file came from this project, follow [Verify a PHP release asset](SECURITY.md#verify-a-php-release-asset).
2. Place `CsvTable.php` in your project, and load it with `require_once`:

   ```php
   require_once __DIR__ . '/path/to/CsvTable.php';

   use AlexSkrypnyk\CsvTable\CsvTable;
   ```

   In a project with its own Composer autoloader, register the namespace against the file's directory in `composer.json` instead:

   ```json
   {
       "autoload": {
           "psr-4": {
               "AlexSkrypnyk\\CsvTable\\": "path/to/directory/"
           }
       }
   }
   ```

   Then regenerate the autoloader:

   ```bash
   composer dump-autoload
   ```

## 🚀 Usage

Given a CSV file with the following content:

```csv
col11,col12,col13
col21,col22,col23
col31,col32,col33
```

### From string

```php
$csv = file_get_contents($csv_file);
print (new CsvTable($csv))->format();
```

will produce identical CSV content by default:

```csv
col11,col12,col13
col21,col22,col23
col31,col32,col33
```

### From file

```php
print (CsvTable::fromFile($file))->format();
```

will produce identical CSV content by default:

```csv
col11,col12,col13
col21,col22,col23
col31,col32,col33
```

`fromFile()` throws an `Exception` when the file is missing or cannot be read.

### Reading the parsed data

`parse()` populates the header and the rows, which are then available through `getHeader()` and `getRows()`. Calling `format()` parses the content automatically, so `parse()` is only needed when reading the data directly.

```php
$table = new CsvTable($csv);
$table->parse();

// ['col11', 'col12', 'col13']
print_r($table->getHeader());

// [['col21', 'col22', 'col23'], ['col31', 'col32', 'col33']]
print_r($table->getRows());
```

### Custom separator, enclosure and escape characters

The constructor and `fromFile()` both accept the separator, enclosure and escape characters used to *read* the content. They default to `,`, `"` and `\`.

```php
// Parse semicolon-separated content.
$table = new CsvTable($csv_semicolon, ';');

// The same, reading from a file.
$table = CsvTable::fromFile($file_semicolon, ';');
```

These characters apply to parsing only. The `csv` formatter writes using its own `separator`, `enclosure` and `escape` options, so semicolon-separated input is written back as comma-separated content unless the formatter is told otherwise:

```php
$table = new CsvTable($csv_semicolon, ';');

// Comma-separated output.
print $table->format();

// Semicolon-separated output.
print $table->format(NULL, ['separator' => ';']);
```

### Using `table` formatter

```php
print (CsvTable::fromFile($file))->format('table');
```

will produce table content:

```text
col11|col12|col13
-----------------
col21|col22|col23
col31|col32|col33
```

### Using `table` formatter without a header

```php
print (CsvTable::fromFile($file))->withoutHeader()->format('table');
```

will produce table content:

```text
col11|col12|col13
col21|col22|col23
col31|col32|col33
```

`withHeader()` restores the default behaviour of treating the first row as a header.

### Using `markdown_table` formatter

```php
print (CsvTable::fromFile($file))->format('markdown_table');
```

will produce Markdown table:

```markdown
| col11 | col12 | col13 |
|-------|-------|-------|
| col21 | col22 | col23 |
| col31 | col32 | col33 |
```

### Formatter options

Options are passed as the second argument to `format()` and are merged over the defaults below.

| Formatter        | Option                 | Default | Description                                     |
|------------------|------------------------|---------|-------------------------------------------------|
| `csv`            | `separator`            | `,`     | Character written between values.               |
| `csv`            | `enclosure`            | `"`     | Character used to enclose values.               |
| `csv`            | `escape`               | `\`     | Character used to escape special characters.    |
| `table`          | `column_separator`     | `\|`    | String written between columns.                 |
| `table`          | `row_separator`        | `\n`    | String written between rows.                    |
| `markdown_table` | `column_separator`     | `\|`    | String written between columns.                 |
| `markdown_table` | `row_separator`        | `\n`    | String written between rows.                    |
| `markdown_table` | `header_separator`     | `-`     | Character filling the row under the header.     |
| `markdown_table` | `value_row_separator`  | `<br/>` | Replaces newlines found within a value.         |

```php
print (CsvTable::fromFile($file))
  ->format('markdown_table', ['header_separator' => '=']);
```

will produce:

```markdown
| col11 | col12 | col13 |
|=======|=======|=======|
| col21 | col22 | col23 |
| col31 | col32 | col33 |
```

### Custom formatter as an anonymous callback

A formatter receives the header columns, the rows and the options, and returns the formatted string.

```php
print (CsvTable::fromFile($file))->format(function ($header, $rows, $options) {
  $output = '';

  if (count($header) > 0) {
    $output = implode('|', $header);
    $output .= "\n" . str_repeat('=', strlen($output)) . "\n";
  }

  return $output . implode("\n", array_map(static function ($row): string {
    return implode('|', $row);
  }, $rows));
});
```

will produce:

```text
col11|col12|col13
=================
col21|col22|col23
col31|col32|col33
```

### Custom formatter as a class with default `format` method

When a class name is passed, its static `format()` method is called.

```php
print (CsvTable::fromFile($file))
  ->withoutHeader()
  ->format(CustomFormatter::class);
```

### Custom formatter as a class with a custom method and options

```php
$formatter_options = ['option1' => 'value1', 'option2' => 'value2'];

print (CsvTable::fromFile($file))
  ->withoutHeader()
  ->format([CustomFormatter::class, 'customFormat'], $formatter_options);
```

`format()` throws an `Exception` when the value passed to it cannot be resolved to a callable.

## 🔀 Column Manipulation

Given a CSV file with the following content:

```csv
Name,Age,City,Country
John,30,New York,USA
Jane,25,London,UK
```

### Reorder columns with `columnOrder()`

Reorder columns by specifying the desired order. Columns not specified are appended in their original order.

```php
print (CsvTable::fromFile($file))
  ->columnOrder(['City', 'Name'])
  ->format('markdown_table');
```

will produce:

```markdown
| City     | Name | Age | Country |
|----------|------|-----|---------|
| New York | John | 30  | USA     |
| London   | Jane | 25  | UK      |
```

### Filter to specific columns with `onlyColumns()`

Keep only the specified columns in the output, in the order specified.

```php
print (CsvTable::fromFile($file))
  ->onlyColumns(['Name', 'City'])
  ->format('markdown_table');
```

will produce:

```markdown
| Name | City     |
|------|----------|
| John | New York |
| Jane | London   |
```

### Exclude columns with `withoutColumns()`

Exclude specified columns from the output. The remaining columns keep their original order.

```php
print (CsvTable::fromFile($file))
  ->withoutColumns(['Age', 'Country'])
  ->format('markdown_table');
```

will produce:

```markdown
| Name | City     |
|------|----------|
| John | New York |
| Jane | London   |
```

### Using column indices

All column methods accept both column names (strings) and zero-based indices (integers). An unknown name or an out-of-range index throws an `InvalidArgumentException`.

```php
// Using indices.
print (CsvTable::fromFile($file))->columnOrder([2, 0])->format();

// Using mixed names and indices.
print (CsvTable::fromFile($file))->onlyColumns(['Name', 2])->format();
```

Names are resolved against the header, so content parsed with `withoutHeader()` can only be addressed by index.

### Combining column transformations

Column transformations are applied in order: `onlyColumns()` → `withoutColumns()` → `columnOrder()`.

```php
print (CsvTable::fromFile($file))
  ->withoutColumns(['Age'])
  ->columnOrder(['Country', 'City'])
  ->format('markdown_table');
```

will produce:

```markdown
| Country | City     | Name |
|---------|----------|------|
| USA     | New York | John |
| UK      | London   | Jane |
```

### Reset column transformations

`resetColumns()` clears all three transformations at once. `resetColumnOrder()`, `resetOnlyColumns()` and `resetWithoutColumns()` clear them individually.

```php
$table = CsvTable::fromFile($file);

// Apply and use transformations.
$table->columnOrder(['City', 'Name']);
print $table->format();

// Reset and format without transformations.
print $table->resetColumns()->format();
```

## 🔒 Security

CsvTable treats CSV content as data: `parse()` reads it with `fgetcsv()` and stores each value as a string. Keep these 2 inputs under your own control, because CsvTable acts on them as given:

- The formatter passed to `format()`. CsvTable calls the callable, or resolves a string to a PHP function, a class with a static `format()` method or a built-in formatter and calls that.
- The path passed to `fromFile()`. CsvTable reads any file that PHP can read.

The `table` formatter writes values as they are. The `markdown_table` formatter only replaces newlines in values with `value_row_separator`. Escape `table` output before you put it in HTML. Sanitize the HTML that your Markdown renderer makes from `markdown_table` output, because a value can hold a Markdown link such as `[click](javascript:alert(1))`. A `|` in a value splits a Markdown table cell.

The `csv` formatter writes values as they are too. A spreadsheet app can run a value as a formula when it starts with `=`, `+`, `-`, `@`, a tab or a carriage return. Prefix such values with `'` before you share the output with spreadsheet users. Test the prefix in their spreadsheet app, because some apps remove it when they save the file. Also pass `['escape' => '']` to the `csv` formatter. With the default `\` escape, the formatter writes `\"` without doubling the quote, so a spreadsheet can split the value into extra cells that start with `=`.

The `markdown_table` formatter pads every cell to the widest value in its column. Output size grows with the row count times that width, so 1 long value in a large file can exhaust the PHP memory limit. Cap the size of untrusted CSV content before you format it as a Markdown table.

To report a vulnerability or verify a downloaded release, follow [`SECURITY.md`](SECURITY.md).

## 🤝 Contributing

Report bugs and request features in [GitHub issues](https://github.com/AlexSkrypnyk/CsvTable/issues).

See [`CONTRIBUTING.md`](CONTRIBUTING.md) for local development setup and the linting and testing commands.

## 🔄 Updating

To pull the latest infrastructure from the template into this project, ask Claude Code to "update scaffold" - see [`AGENTS.md`](AGENTS.md) for details.

---
_This repository was created using the [Scaffold](https://getscaffold.dev/) project template_
