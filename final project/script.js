/**
 * This function animates a number from 0 to a target value.
 * @param {string} id - The ID of the HTML element to update.
 */
function animateCounter(id) {
    const element = document.getElementById(id);
    if (!element) return; // Exit if the element doesn't exist

    // Get the target number from the data-target attribute
    const finalTarget = parseInt(element.getAttribute('data-target'), 10);

    // If the target is not a valid number or is 0, just set the text and exit
    if (isNaN(finalTarget) || finalTarget === 0) {
        element.textContent = '0+';
        return;
    }

    let current = 0;
    // Calculate the increment to make the animation last about 2 seconds
    const increment = finalTarget / 100; 

    const timer = setInterval(() => {
        current += increment;
        if (current >= finalTarget) {
            current = finalTarget;
            clearInterval(timer);
        }
        // Format the number with commas and add a plus sign
        element.textContent = Math.floor(current).toLocaleString() + '+';
    }, 20); // Run every 20 milliseconds
}

/**
 * This sets up an Intersection Observer to trigger the counter animation
 * only when the stats section becomes visible on the screen.
 */
document.addEventListener('DOMContentLoaded', () => {
    const statsSection = document.querySelector('.stats');

    if (!statsSection) return;

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            // If the stats section is intersecting with the viewport
            if (entry.isIntersecting) {
                // Animate each of the stat numbers
                animateCounter('meals');
                animateCounter('donors');
                animateCounter('recipients');
                animateCounter('cities');
                
                // Stop observing once the animation has been triggered
                observer.unobserve(entry.target);
            }
        });
    }, {
        threshold: 0.1 // Trigger when at least 10% of the element is visible
    });

    // Start observing the stats section
    observer.observe(statsSection);
});

