# Optimum Wellness Centres · Clinic directory

The [clinic website](https://optimumwellnesscentres.com/) brings location information, services and opening hours together. This public example isolates the directory from the full WordPress site.

[Watch the 14-second walkthrough](walkthrough.mp4)

![Clinic directory preview](preview.png)

Download the repository and open `index.html`. Choose a service, switch between clinics and compare the weekday and weekend hours. The exterior photos show six Optimum locations. The hours and service combinations are sample data. Use the clinic website for current information.

## From WordPress to the directory

- `directory.php` contains the service parser and hours formatting functions adapted from the custom WordPress plugin. A location with no recorded hours gets an empty schedule.
- `build.php` supplies example records in place of WordPress metadata. Run `php build.php` with PHP 8 to check the basic cases and regenerate `clinics.js`.
- `index.html` is an offline view of those records. It needs no map service, booking account or WordPress installation.

This example includes only the directory component. Photography and marks belong to their respective owners.
