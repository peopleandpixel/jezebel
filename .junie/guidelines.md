### Project Guidelines

#### Build/Configuration Instructions
- **PHP Version**: Requires PHP 8.4 or higher.
- **Dependencies**: Use [Composer](https://getcomposer.org/) to install dependencies.
  ```bash
  composer install
  ```
- **Directory Permissions**: Ensure `tmp/` and `var/logs/` are writable by the web server.

#### Testing Information
- **Testing Framework**: [PHPUnit](https://phpunit.de/) is used for testing.
- **Configuration**: `phpunit.xml` in the root directory defines the test suites and source coverage.
- **Running Tests**:
  ```bash
  ./vendor/bin/phpunit
  ```
- **Adding New Tests**:
  - Place new tests in the `tests/` directory.
  - Test classes should extend `PHPUnit\Framework\TestCase`.
  - Example test:
    ```php
    <?php
    namespace Jezebel\Tests;
    use PHPUnit\Framework\TestCase;
    use Jezebel\Infrastructure\DI\DI;

    class ExampleTest extends TestCase {
        public function testDIContainerInitialization(): void {
            $di = DI::getInstance();
            $this->assertInstanceOf(DI::class, $di);
            $this->assertNotNull(DI::$container);
        }
    }
    ```

#### Additional Development Information
- **Architecture**:
  - **Slim Framework**: Used for routing and PSR-7 middleware (see `bin/server.php`).
  - **PHP-DI**: Used for dependency injection.
  - **Latte**: The project uses [Latte 3](https://latte.nette.org/) for templating. Templates are located in `templates/` and cached in `tmp/templates/`.
- **Code Style**:
  - Follows PSR-12 coding standards.
  - Leverages PHP 8.4 features such as **Property Hooks** (see `src/Infrastructure/Logging/Logging.php`) and **Readonly Properties**.
- **Logging**:
  - Monolog is used for logging. Logs are stored in `var/logs/`.
- **Infrastructure Patterns**:
  - **Singletons**: Infrastructure components often use a `SingletonTrait`.
  - **DI Container**: Global access to the container is provided through `Jezebel\Infrastructure\DI\DI::$container`.
