<?php

declare(strict_types=1);

namespace AlexSkrypnyk\CsvTable;

/**
 * Manipulates CSV data and outputs it in various formats.
 *
 * Implemented as a single class for portability.
 *
 * By default, the CSV data is parsed with a header row and formatted as CSV.
 *
 * A custom formatter allows the parsed CSV data to be output in an alternative
 * format.
 */
class CsvTable {

  /**
   * Array containing the header row from the CSV data.
   *
   * @var array<string>
   */
  protected array $header = [];

  /**
   * Array containing all non-header rows from the CSV data.
   *
   * @var array<array<string>>
   */
  protected array $rows = [];

  /**
   * Set to TRUE if the CSV data should be parsed with a header row.
   */
  protected bool $shouldParseHeader = TRUE;

  /**
   * Column order configuration.
   *
   * @var array<int|string>|null
   */
  protected ?array $columnOrder = NULL;

  /**
   * Columns to include (filter).
   *
   * @var array<int|string>|null
   */
  protected ?array $onlyColumns = NULL;

  /**
   * Columns to exclude.
   *
   * @var array<int|string>|null
   */
  protected ?array $withoutColumns = NULL;

  /**
   * Constructs a CsvTable object.
   *
   * @param string $csvString
   *   The CSV data as a string.
   * @param string $csvSeparator
   *   The character used to separate values in the CSV data. Defaults to ','.
   * @param string $csvEnclosure
   *   The character used to enclose values in the CSV data. Defaults to '"'.
   * @param string $csvEscape
   *   The character used to escape special characters in the CSV data.
   *   Defaults to '\\'.
   */
  final public function __construct(
    protected string $csvString,
    protected string $csvSeparator = ',',
    protected string $csvEnclosure = '"',
    protected string $csvEscape = '\\',
  ) {
  }

  /**
   * Get header columns.
   *
   * @return array<string>
   *   Array of header columns.
   */
  public function getHeader(): array {
    return $this->header;
  }

  /**
   * Get rows without the header.
   *
   * @return array<array<string>>
   *   Array of rows without the header.
   */
  public function getRows(): array {
    return $this->rows;
  }

  /**
   * Indicates that the CSV data has a header row.
   */
  public function withHeader(): static {
    $this->shouldParseHeader = TRUE;

    return $this;
  }

  /**
   * Indicates that the CSV data does not have a header row.
   */
  public function withoutHeader(): static {
    $this->shouldParseHeader = FALSE;

    return $this;
  }

  /**
   * Set the column order for output.
   *
   * Specified columns appear first in the given order, then unspecified
   * columns are appended preserving their original relative order.
   *
   * @param array<int|string> $order
   *   Column names (strings) or zero-based indices (integers).
   */
  public function columnOrder(array $order): static {
    $this->columnOrder = $order;

    return $this;
  }

  /**
   * Filter to only the specified columns.
   *
   * Columns are output in the order specified.
   *
   * @param array<int|string> $columns
   *   Column names (strings) or zero-based indices (integers).
   */
  public function onlyColumns(array $columns): static {
    $this->onlyColumns = $columns;

    return $this;
  }

  /**
   * Exclude the specified columns.
   *
   * Remaining columns keep their original order.
   *
   * @param array<int|string> $columns
   *   Column names (strings) or zero-based indices (integers).
   */
  public function withoutColumns(array $columns): static {
    $this->withoutColumns = $columns;

    return $this;
  }

  /**
   * Clear column ordering.
   */
  public function resetColumnOrder(): static {
    $this->columnOrder = NULL;

    return $this;
  }

  /**
   * Clear column filter.
   */
  public function resetOnlyColumns(): static {
    $this->onlyColumns = NULL;

    return $this;
  }

  /**
   * Clear column exclusions.
   */
  public function resetWithoutColumns(): static {
    $this->withoutColumns = NULL;

    return $this;
  }

  /**
   * Clear all column transformations.
   */
  public function resetColumns(): static {
    $this->columnOrder = NULL;
    $this->onlyColumns = NULL;
    $this->withoutColumns = NULL;

    return $this;
  }

  /**
   * Parse the CSV string into header and rows.
   *
   * @throws \Exception
   *   When the memory stream cannot be opened.
   */
  public function parse(): void {
    $rows = [];

    $stream = fopen('php://memory', 'r+');

    if (!$stream) {
      // @codeCoverageIgnoreStart
      throw new \Exception('Unable to open memory stream.');
      // @codeCoverageIgnoreEnd
    }

    fwrite($stream, $this->csvString);
    rewind($stream);

    while (($row = fgetcsv($stream, 0, $this->csvSeparator, $this->csvEnclosure, $this->csvEscape)) !== FALSE) {
      $rows[] = array_map(fn($value): string => $value ?? '', $row);
    }

    fclose($stream);

    if (!$this->shouldParseHeader || $rows === []) {
      $this->header = [];
      $this->rows = $rows;

      return;
    }

    $this->header = array_shift($rows);
    $this->rows = $rows;
  }

  /**
   * Create a CsvTable object from a file.
   *
   * @param string $filepath
   *   Path to the CSV file.
   * @param string $separator
   *   The character used to separate values in the CSV data. Defaults to ','.
   * @param string $enclosure
   *   The character used to enclose values in the CSV data. Defaults to '"'.
   * @param string $escape
   *   The character used to escape special characters in the CSV data.
   *   Defaults to '\\'.
   *
   * @return CsvTable
   *   A new CsvTable object containing the contents of the file.
   *
   * @throws \Exception
   *   When the file is not readable.
   */
  public static function fromFile(string $filepath, string $separator = ',', string $enclosure = '"', string $escape = '\\'): CsvTable {
    if (!is_readable($filepath)) {
      throw new \Exception(sprintf('Unable to read the file %s.', $filepath));
    }

    $csv = file_get_contents($filepath);

    if ($csv === FALSE) {
      // @codeCoverageIgnoreStart
      throw new \Exception(sprintf('Unable to read the file %s.', $filepath));
      // @codeCoverageIgnoreEnd
    }

    return new static($csv, $separator, $enclosure, $escape);
  }

  /**
   * Format the CSV data.
   *
   * @param string|array<int, string>|callable|null $formatter
   *   Formatter to use. Can be a function name, a class name, a closure, an
   *   array containing a class name and a method name, or a predefined
   *   formatter available as format<Name> method. If NULL is provided, the
   *   'CSV' formatter will be used.
   * @param array<mixed> $options
   *   An array of options to pass to the formatter. Defaults to an empty array.
   *
   * @return string
   *   The formatted output.
   *
   * @throws \Exception
   *   When the formatter is not callable.
   */
  public function format(string|array|callable|null $formatter = NULL, array $options = []): string {
    $formatter ??= 'csv';

    if (is_string($formatter) && !function_exists($formatter)) {
      if (class_exists($formatter)) {
        $formatter = [$formatter, 'format'];
      }
      else {
        $name = str_replace(' ', '', ucwords(str_replace(['-', '_'], ' ', strtolower($formatter))));
        $method = 'format' . $name;
        // An empty name resolves to format() itself, which would call the
        // parsed header row as the formatter.
        $formatter = $name !== '' && method_exists($this, $method) ? [$this, $method] : NULL;
      }
    }

    if (!is_callable($formatter)) {
      throw new \Exception('Formatter must be callable.');
    }

    $this->parse();

    $this->applyColumnTransformations();

    return call_user_func($formatter, $this->header, $this->rows, $options);
  }

  /**
   * Resolve column identifier to index.
   *
   * @param int|string $column
   *   Column name or index.
   * @param array<string> $header
   *   Header row for name resolution.
   * @param int $total_columns
   *   Total number of columns.
   *
   * @return int
   *   Zero-based column index.
   *
   * @throws \InvalidArgumentException
   *   When column cannot be resolved.
   */
  protected function resolveColumnIndex(int|string $column, array $header, int $total_columns): int {
    if (is_int($column)) {
      if ($column < 0 || $column >= $total_columns) {
        throw new \InvalidArgumentException(sprintf('Column index %d is out of bounds (0-%d).', $column, $total_columns - 1));
      }

      return $column;
    }

    $index = array_search($column, $header, TRUE);

    if ($index === FALSE) {
      throw new \InvalidArgumentException(sprintf('Column "%s" not found in header.', $column));
    }

    return (int) $index;
  }

  /**
   * Apply column transformations to header and rows in place.
   *
   * Transformations are applied in order:
   * 1. onlyColumns - filter to specified columns.
   * 2. withoutColumns - exclude specified columns.
   * 3. columnOrder - reorder columns.
   *
   * Mutates $this->header and $this->rows directly to reduce memory overhead.
   */
  protected function applyColumnTransformations(): void {
    if ($this->onlyColumns === NULL && $this->withoutColumns === NULL && $this->columnOrder === NULL) {
      return;
    }

    $total_columns = count($this->header) > 0 ? count($this->header) : count($this->rows[0] ?? []);

    if ($total_columns === 0) {
      return;
    }

    $indices = $this->resolveColumnIndices($total_columns);

    $new_header = [];

    foreach ($indices as $index) {
      if (isset($this->header[$index])) {
        $new_header[] = $this->header[$index];
      }
    }

    $this->header = $new_header;

    foreach ($this->rows as $i => $row) {
      $new_row = [];

      foreach ($indices as $index) {
        $new_row[] = $row[$index] ?? '';
      }

      $this->rows[$i] = $new_row;
    }
  }

  /**
   * Resolve the column indices selected by the configured transformations.
   *
   * @param int $total_columns
   *   Total number of columns.
   *
   * @return array<int>
   *   Zero-based column indices in output order.
   *
   * @throws \InvalidArgumentException
   *   When a column cannot be resolved.
   */
  protected function resolveColumnIndices(int $total_columns): array {
    $indices = range(0, $total_columns - 1);

    if ($this->onlyColumns !== NULL) {
      $indices = [];

      foreach ($this->onlyColumns as $column) {
        $indices[] = $this->resolveColumnIndex($column, $this->header, $total_columns);
      }
    }

    if ($this->withoutColumns !== NULL) {
      $exclude_indices = [];

      foreach ($this->withoutColumns as $column) {
        $exclude_indices[] = $this->resolveColumnIndex($column, $this->header, $total_columns);
      }

      $indices = array_values(array_diff($indices, $exclude_indices));
    }

    if ($this->columnOrder === NULL) {
      return $indices;
    }

    $ordered_indices = [];

    foreach ($this->columnOrder as $column) {
      $index = $this->resolveColumnIndex($column, $this->header, $total_columns);

      if (in_array($index, $indices, TRUE)) {
        $ordered_indices[] = $index;
      }
    }

    foreach ($indices as $index) {
      if (!in_array($index, $ordered_indices, TRUE)) {
        $ordered_indices[] = $index;
      }
    }

    return $ordered_indices;
  }

  /**
   * Format as CSV.
   *
   * @param array<string> $header
   *   An array containing the header row.
   * @param array<array<string>> $rows
   *   An array containing all non-header rows.
   * @param array<string,string> $options
   *   An array of options for the formatter.
   *
   * @return string
   *   The formatted output.
   *
   * @throws \Exception
   *   When the temporary memory stream cannot be opened.
   */
  public static function formatCsv(array $header, array $rows, array $options): string {
    $options += [
      'separator' => ',',
      'enclosure' => '"',
      'escape' => '\\',
    ];

    $stream = fopen('php://temp/maxmemory:' . (5 * 1024 * 1024), 'r+');
    if (!$stream) {
      // @codeCoverageIgnoreStart
      throw new \Exception('Unable to open temporary memory stream.');
      // @codeCoverageIgnoreEnd
    }

    if (count($header) > 0) {
      fputcsv($stream, $header, $options['separator'], $options['enclosure'], $options['escape']);
    }

    foreach ($rows as $row) {
      fputcsv($stream, $row, $options['separator'], $options['enclosure'], $options['escape']);
    }

    rewind($stream);
    $output = (string) stream_get_contents($stream);
    fclose($stream);

    return $output;
  }

  /**
   * Format as a table.
   *
   * @param array<string> $header
   *   An array containing the header row.
   * @param array<array<string>> $rows
   *   An array containing all non-header rows.
   * @param array<string,string> $options
   *   An array of options for the formatter.
   *
   * @return string
   *   The formatted output.
   */
  public static function formatTable(array $header, array $rows, array $options): string {
    $output = '';

    $options += [
      'column_separator' => '|',
      'row_separator' => "\n",
    ];

    if (count($header) > 0) {
      $output = implode($options['column_separator'], $header) . $options['row_separator'];
      $output .= str_repeat('-', strlen($output) - strlen($options['row_separator'])) . $options['row_separator'];
    }

    return $output . implode($options['row_separator'], array_map(fn(array $row): string => implode($options['column_separator'], $row), $rows));
  }

  /**
   * Format as a Markdown table.
   *
   * @param array<string> $header
   *   An array containing the header row.
   * @param array<array<string>> $rows
   *   An array containing all non-header rows.
   * @param array<string,string> $options
   *   An array of options for the formatter.
   *
   * @return string
   *   The formatted output.
   */
  public static function formatMarkdownTable(array $header, array $rows, array $options): string {
    $output = '';

    $options += [
      'column_separator' => '|',
      'row_separator' => "\n",
      'header_separator' => '-',
      'value_row_separator' => '<br/>',
    ];

    $process_value = fn(string $value): string => (string) preg_replace('/(\r\n|\n|\r)/', $options['value_row_separator'], $value);

    $create_row = function (array $row, array $widths) use ($options): string {
      $row = array_pad($row, count($widths), '');

      $output = array_map(
        str_pad(...),
        $row,
        $widths
      );

      return $options['column_separator'] . ' ' . implode(' ' . $options['column_separator'] . ' ', $output)
        . ' ' . $options['column_separator'] . $options['row_separator'];
    };

    $create_header_separator = function (array $widths) use ($options): string {
      $output = $options['column_separator'];

      for ($i = 0; $i < count($widths) - 1; $i++) {
        $output .= str_repeat($options['header_separator'], $widths[$i] + 2);
        $output .= $options['column_separator'];
      }

      return $output . str_repeat($options['header_separator'], $widths[count($widths) - 1] + 2) . $options['column_separator'] . $options['row_separator'];
    };

    $header = array_map($process_value, $header);

    $rows = array_map(fn(array $row): array => array_map($process_value, $row), $rows);

    $all_rows = count($header) > 0 ? array_merge([$header], $rows) : $rows;
    $widths = [];

    if (count($all_rows) > 0) {
      $max_columns = max(array_map(count(...), $all_rows));

      for ($i = 0; $i < $max_columns; $i++) {
        $max_width = 0;

        foreach ($all_rows as $row) {
          if (isset($row[$i])) {
            $max_width = max($max_width, strlen($row[$i]));
          }
        }

        $widths[] = $max_width;
      }
    }

    if (count($header) > 0) {
      $output .= $create_row($header, $widths);
      $output .= $create_header_separator($widths);
    }

    return $output . array_reduce($rows, fn($carry, $row): string => $carry . $create_row($row, $widths), '');
  }

}
