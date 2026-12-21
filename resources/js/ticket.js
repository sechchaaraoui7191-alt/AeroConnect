import html2pdf from 'html2pdf.js';
import { initDestinationPhoto } from './destination-photo.js';

const passengerForm = document.querySelector('#passenger-form');

if (passengerForm) {
    const flightSummary = document.querySelector('#ticket-flight-summary');
    const confirmButton = passengerForm.querySelector('[type="submit"]');

    const savedFlight = sessionStorage.getItem('aeroconnect:selected-flight');

    let selectedFlight = null;

    if (!savedFlight) {
        flightSummary.textContent =
            'Aucun vol sélectionné. Veuillez retourner au tableau de bord.';

        confirmButton.disabled = true;
    } else {
        try {
            selectedFlight = JSON.parse(savedFlight);
            
            if (!selectedFlight || typeof selectedFlight !== 'object') {
                throw new Error('Invalid flight data');
            }
                        
            

            if (!selectedFlight || typeof selectedFlight !== 'object') {
                throw new Error('Invalid flight data');
            }

            flightSummary.textContent = '';

            const details = [
                ['Vol', selectedFlight.number],
                ['Départ', selectedFlight.origin],
                ['Destination', selectedFlight.destination],
                ['Date', selectedFlight.date],
                ['Heure de départ', selectedFlight.departure],
                ["Heure d'arrivée", selectedFlight.arrival],
                ['Prix', `${selectedFlight.price ?? ''} ${selectedFlight.currency ?? ''}`],
            ];

            details.forEach(([label, value]) => {
                const item = document.createElement('div');
                item.className = 'db-ticket-flight-detail';

                const title = document.createElement('span');
                title.textContent = label;

                const content = document.createElement('strong');
                content.textContent = value ?? 'Non disponible';

                item.appendChild(title);
                item.appendChild(content);

                flightSummary.appendChild(item);
            });

            const flightFields = [
                'number',
                'origin',
                'destination',
                'date',
                'departure',
                'arrival',
                'price',
                'currency',
            ];

            flightFields.forEach((field) => {
                const input = document.createElement('input');

                input.type = 'hidden';
                input.name = `flight[${field}]`;
                input.value = selectedFlight[field] ?? '';

                passengerForm.appendChild(input);
            });

        } catch {
            flightSummary.textContent =
                'Les informations du vol sont invalides. Veuillez recommencer.';

            confirmButton.disabled = true;
        }
    }
}


                                            
                                 
                                            


const cityDiscovery = document.querySelector('[data-city-discovery]');

if (cityDiscovery) {
    const savedFlight = sessionStorage.getItem(
        'aeroconnect:selected-flight'
    );

    if (savedFlight) {
        try {
            const selectedFlight = JSON.parse(savedFlight);

            const cities = [
                {
                    type: 'origin',
                    name: selectedFlight.origin,
                },
                {
                    type: 'destination',
                    name: selectedFlight.destination,
                },
            ];

            cities.forEach(({ type, name }) => {
                const card = cityDiscovery.querySelector(
                    `[data-city-name="${type}"]`
                )?.closest('.db-city-card');

                if (!card) return;

                const cityLabel = card.querySelector(
                    '[data-city-name]'
                );

                const figure = card.querySelector(
                    '[data-destination-photo]'
                );

                if (cityLabel) {
                     cityLabel.textContent = name || 'Non disponible';
                 }
                                                  
const reviewLink = card.querySelector('[data-city-review-link]');

if (reviewLink && name) {
    const reviewsUrl = new URL(
        card.dataset.reviewUrl,
        window.location.origin
    );

    reviewsUrl.searchParams.set('city', name);
    reviewLink.href = reviewsUrl.toString();

                                                                         
    reviewLink.addEventListener('click', (event) => {
        event.stopPropagation();
    });
}

                                                       
                if (name) {
                    const reviewsUrl = new URL(
                          card.dataset.reviewUrl,
                          window.location.origin
                     );

                     reviewsUrl.searchParams.set('city', name);

                    const goToReviews = () => {
                         window.location.href = reviewsUrl.toString();
                     };

                     card.addEventListener('click', goToReviews);

                      card.addEventListener('keydown', (event) => {
                      if (event.key === 'Enter' || event.key === ' ') {
                        event.preventDefault();
                        goToReviews();
                      }
                  });
                }

                if (figure && name) {
                    const updatePhoto = initDestinationPhoto(figure);
                    updatePhoto(name);
                }
            });

        } catch (error) {
            console.error(
                'Erreur lors du chargement des villes :',
                error
            );
        }
    }
}
const ticketPage = document.querySelector('[data-ticket-animation]');

if (ticketPage) {
    const downloadButton = ticketPage.querySelector('[data-ticket-download]');
    const ticketPaper = ticketPage.querySelector('[data-ticket-paper]');
    const printer = ticketPage.querySelector('.db-ticket-printer');
    const printerSlot = printer?.querySelector('.db-printer-slot');
    const planeIcon = downloadButton?.querySelector('[data-ticket-plane]');

    let isAnimating = false;

    if (downloadButton && ticketPaper && printerSlot && planeIcon) {

        downloadButton.addEventListener('click', async () => {
            if (isAnimating) return;

            isAnimating = true;
            downloadButton.disabled = true;

            const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            ticketPaper.style.display = 'flex';
            ticketPaper.classList.add('db-ticket-printing');
            ticketPaper.style.clipPath = 'inset(0 0 100% 0)';
            const buttonRect = planeIcon.getBoundingClientRect();
            const slotRect = printerSlot.getBoundingClientRect();

            const startX = buttonRect.left + buttonRect.width / 2;
            const startY = buttonRect.top + buttonRect.height / 2;

            const endX = slotRect.left + slotRect.width / 2;
            const endY = slotRect.top + slotRect.height / 2;

            const plane = document.createElement('span');
            plane.innerHTML = '<svg viewBox="0 0 24 24" width="38" height="38" fill="currentColor" aria-hidden="true"><path d="M21 16v-2l-8-5V3.5a1.5 1.5 0 0 0-3 0V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5z"/></svg>';
            plane.setAttribute('aria-hidden', 'true');

            plane.removeAttribute('data-ticket-plane');
            plane.className = 'db-flying-plane';

            Object.assign(plane.style, {
                position: 'fixed',
                left: `${startX}px`,
                top: `${startY}px`,
                fontSize: '30px',
                zIndex: '999999',
                color: '#2563eb',
                transform: 'translate(-50%, -50%)',
            });

            document.body.appendChild(plane);
            planeIcon.style.visibility = 'hidden';

            const returnPlane = async () => {
                const position = plane.getBoundingClientRect();
                await plane.animate([
                    {
                        left: `${position.left + position.width / 2}px`,
                        top: `${position.top + position.height / 2}px`,
                        transform: 'translate(-50%, -50%) rotate(180deg)',
                    },
                    {
                        left: `${startX + (endX - startX) * 0.5}px`,
                        top: `${startY + (endY - startY) * 0.5 - 100}px`,
                        transform: 'translate(-50%, -50%) rotate(195deg)',
                    },
                    {
                        left: `${startX}px`,
                        top: `${startY}px`,
                        transform: 'translate(-50%, -50%) rotate(180deg)',
                    },
                ], {
                    duration: reducedMotion ? 1 : 600,
                    easing: 'ease-in-out',
                    fill: 'forwards',
                }).finished;
            };

            try {
                                              

                await plane.animate([
                    {
                        left: `${startX}px`,
                        top: `${startY}px`,
                        transform: 'translate(-50%, -50%) rotate(0deg)',
                    },
                    {
                        left: `${startX + (endX - startX) * 0.5}px`,
                        top: `${startY + (endY - startY) * 0.5 - 100}px`,
                        transform: 'translate(-50%, -50%) rotate(0deg)',
                    },
                    {
                        left: `${endX}px`,
                        top: `${endY}px`,
                        transform: 'translate(-50%, -50%) rotate(0deg)',
                    },
                ], {
                    duration: reducedMotion ? 1 : 1200,
                    easing: 'ease-in-out',
                    fill: 'forwards',
                }).finished;

                const paperRect = ticketPaper.getBoundingClientRect();
                const pullX = paperRect.left + paperRect.width / 2;
                await plane.animate([
                    { left: `${endX}px`, top: `${endY}px`, transform: 'translate(-50%, -50%) rotate(0deg)' },
                    { left: `${pullX}px`, top: `${paperRect.top + 22}px`, transform: 'translate(-50%, -50%) rotate(180deg)' },
                ], { duration: reducedMotion ? 1 : 350, fill: 'forwards', easing: 'ease-in-out' }).finished;
                const timing = { duration: reducedMotion ? 1 : 2400, easing: 'cubic-bezier(.35,0,.25,1)', fill: 'forwards' };
                const paperAnimation = ticketPaper.animate([
                    { clipPath: 'inset(0 0 100% 0)' },
                    { clipPath: 'inset(0 0 0% 0)' },
                ], timing);
                const pullAnimation = plane.animate([
                    { left: `${pullX}px`, top: `${paperRect.top + 22}px`, transform: 'translate(-50%, -50%) rotate(180deg)' },
                    { left: `${pullX}px`, top: `${paperRect.bottom + 22}px`, transform: 'translate(-50%, -50%) rotate(180deg)' },
                ], timing);
                await Promise.all([paperAnimation.finished, pullAnimation.finished]);
                ticketPaper.style.clipPath = '';
                paperAnimation.cancel();

                                         

                downloadButton.querySelector('span').textContent =
                     'Création du PDF...';

                const ticketReference =
                      ticketPage.querySelector('.db-ticket-reference')?.textContent.trim()
                      || 'billet';

                const flightPath = ticketPaper.querySelector('.db-ticket-flight-path');

                flightPath?.classList.add('db-ticket-pdf-mode');

                try {
                    await html2pdf()
                         .set({
                               margin: 8,
                               filename: `AeroConnect-${ticketReference}.pdf`,
                               image: {
                                        type: 'jpeg',
                                        quality: 0.98,
                                 },
                                html2canvas: {
                                    scale: 2,
                                    useCORS: true,
                                    backgroundColor: '#ffffff',
                                    scrollY: 0,
                                 },
                                jsPDF: {
                                   unit: 'mm',
                                   format: 'a4',
                                   orientation: 'landscape',
                                  },
                            })
                            .from(ticketPaper)
                             .save();

                    downloadButton.querySelector('span').textContent =
                        'Télécharger à nouveau';

                } finally {
                     flightPath?.classList.remove('db-ticket-pdf-mode');
                }

            } catch (error) {
                console.error('Erreur animation ou PDF :', error);

                downloadButton.querySelector('span').textContent =
                    'Réessayer le téléchargement';

            } finally {
                                                 

                try {
                    await returnPlane();
                } catch (error) {
                    console.error('Erreur retour avion :', error);
                }

                plane.remove();
                planeIcon.style.visibility = 'visible';

                                                                
                ticketPaper.style.display = 'flex';
                ticketPaper.classList.add('db-ticket-printing');
                ticketPaper.style.transform = '';
                ticketPaper.style.opacity = '';
                ticketPaper.style.clipPath = '';

                downloadButton.disabled = false;
                isAnimating = false;
            }
        });
    }
}