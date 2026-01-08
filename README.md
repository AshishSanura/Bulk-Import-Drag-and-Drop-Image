### Project Setup Follow Step

## 1. Clone a repository for project setup
--> git clone https://github.com/AshishSanura/Bulk-Import-Drag-and-Drop-Image.git
	 cd Bulk-Import-Drag-and-Drop-Image

## 2. Environment Setup
--> Set up a database in .env

## 3. Project SetUp Install Dependencies
1) Run this command before running the project.
	--> composer update
	--> php artisan migrate
	--> php artisan make:mock-csv (This command creates a demo CSV file containing 10,000 records.)
		->The CSV image should be in the folder path. (Exampel:- (Root folder under) storage\app\public\products\Ashish.jpeg)

	
4) Task - A:- Run this command before running Task-A.
	-->php artisan queue:work (Please run this command)

	--> Task-A Command this for Unit Testing.
		->php artisan test --filter=CsvImportTest