<?php
$scripts = ['js/booking.js'];
App\Core\View::share('scripts', $scripts);
$steps = ['Service', 'Session type', 'Location', 'Date & time', 'Your details', 'Review'];
?>
<?= App\Core\View::partial('partials/page-hero', [
    'title' => 'Book a session',
    'eyebrow' => 'Request to book',
    'lead' => 'Choose what you’d like, where and when. I’ll review your request and confirm by email.',
    'crumbs' => [['Home', '/'], ['Book', '/book']],
]) ?>

<section class="section pt-0">
    <div class="container-xl">
        <?php if (!$bookingEnabled): ?>
            <div class="booking-shell text-center py-5">
                <h2 class="display-title h3">Online booking is paused</h2>
                <p class="text-muted-soft">Please get in touch and I’ll help you find a time.</p>
                <a href="/contact?type=private_session" class="btn btn-primary btn-pill">Contact</a>
            </div>
        <?php else: ?>
        <noscript><div class="alert alert-warning">The booking form needs JavaScript. You can also <a href="/contact?type=private_session">send a request through the contact form</a>.</div></noscript>

        <div class="booking-shell" id="booking-app" data-preselect="<?= e($preselect) ?>" data-csrf="<?= e(csrf_token()) ?>">
            <ol class="booking-progress" aria-label="Booking steps">
                <?php foreach ($steps as $i => $label): ?>
                    <li class="booking-progress__step" data-progress="<?= $i + 1 ?>"><span class="booking-progress__dot"><?= $i + 1 ?></span><span class="booking-progress__label"><?= e($label) ?></span></li>
                <?php endforeach; ?>
            </ol>

            <div class="visually-hidden" aria-live="polite" data-live></div>
            <div class="alert alert-danger d-none" role="alert" data-error></div>

            <form id="booking-form" novalidate>
                <!-- Step 1: service -->
                <fieldset class="booking-step" data-step="1">
                    <legend class="booking-step__title" tabindex="-1">Which session would you like?</legend>
                    <div class="row g-3" data-services><div class="col-12 text-muted-soft" data-loading>Loading services…</div></div>
                </fieldset>

                <!-- Step 2: session type -->
                <fieldset class="booking-step" data-step="2" hidden>
                    <legend class="booking-step__title" tabindex="-1">Who will be practising?</legend>
                    <div class="row g-3" data-session-types></div>
                    <div class="mt-4" data-participants-wrap hidden>
                        <label for="participants" class="form-label">Number of participants</label>
                        <input type="number" class="form-control form-control-narrow" id="participants" name="participants" min="1" value="1" inputmode="numeric" aria-describedby="participants-help">
                        <div class="form-text" id="participants-help" data-participants-help></div>
                    </div>
                </fieldset>

                <!-- Step 3: location -->
                <fieldset class="booking-step" data-step="3" hidden>
                    <legend class="booking-step__title" tabindex="-1">Where would you like to practise?</legend>
                    <div class="row g-3" data-location-types></div>
                    <div class="mt-4" data-location-picker hidden>
                        <label for="location_id" class="form-label" data-location-picker-label>Choose a location</label>
                        <select class="form-select" id="location_id" name="location_id"></select>
                    </div>
                    <p class="form-text mt-3" data-location-note></p>
                </fieldset>

                <!-- Step 4: date & time -->
                <fieldset class="booking-step" data-step="4" hidden>
                    <legend class="booking-step__title" tabindex="-1">Choose a date and preferred time</legend>
                    <div class="row g-4">
                        <div class="col-lg-7">
                            <div class="calendar" data-calendar>
                                <div class="calendar__head">
                                    <button type="button" class="btn btn-icon" data-cal-prev aria-label="Previous month"><?= icon('arrow-left') ?></button>
                                    <h3 class="calendar__month" data-cal-title aria-live="polite"></h3>
                                    <button type="button" class="btn btn-icon" data-cal-next aria-label="Next month"><?= icon('arrow-right') ?></button>
                                </div>
                                <div class="calendar__grid" role="grid" data-cal-grid aria-label="Available dates"></div>
                                <p class="small text-muted-soft mt-2 mb-0"><span class="legend-dot"></span> Dates with available times</p>
                            </div>
                        </div>
                        <div class="col-lg-5">
                            <h3 class="h6 text-uppercase letter-wide text-muted-soft" data-slots-title>Select a date</h3>
                            <div class="slot-grid" data-slots role="radiogroup" aria-label="Available start times"></div>
                        </div>
                    </div>
                </fieldset>

                <!-- Step 5: details -->
                <fieldset class="booking-step" data-step="5" hidden>
                    <legend class="booking-step__title" tabindex="-1">Your details</legend>
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label" for="first_name">First name</label><input class="form-control" id="first_name" name="first_name" autocomplete="given-name" required maxlength="80"></div>
                        <div class="col-md-6"><label class="form-label" for="last_name">Last name</label><input class="form-control" id="last_name" name="last_name" autocomplete="family-name" required maxlength="80"></div>
                        <div class="col-md-6"><label class="form-label" for="email">Email</label><input class="form-control" id="email" name="email" type="email" autocomplete="email" required maxlength="190"></div>
                        <div class="col-md-6"><label class="form-label" for="phone">Phone</label><input class="form-control" id="phone" name="phone" type="tel" autocomplete="tel" required maxlength="25"></div>
                        <div class="col-md-6">
                            <label class="form-label" for="preferred_contact">Preferred way to reach you</label>
                            <select class="form-select" id="preferred_contact" name="preferred_contact">
                                <option value="email">Email</option><option value="phone">Phone call</option><option value="text">Text message</option>
                            </select>
                        </div>
                        <div class="col-12" data-address hidden>
                            <div class="address-box">
                                <p class="small mb-3"><?= icon('home') ?> <strong>Session address.</strong> Used only for your session. <?= e(setting('in_home_travel_note')) ?></p>
                                <div class="row g-3">
                                    <div class="col-12"><label class="form-label" for="address_line">Street address (incl. unit)</label><input class="form-control" id="address_line" name="address_line" autocomplete="street-address" maxlength="190"></div>
                                    <div class="col-md-7"><label class="form-label" for="city">City</label><input class="form-control" id="city" name="city" autocomplete="address-level2" maxlength="100"></div>
                                    <div class="col-md-5"><label class="form-label" for="postal_code">Postcode</label><input class="form-control" id="postal_code" name="postal_code" autocomplete="postal-code" inputmode="numeric" pattern="[0-9]{4}" maxlength="4"></div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="preferences">Preferences <span class="text-muted-soft">(optional)</span></label>
                            <input class="form-control" id="preferences" name="preferences" maxlength="500" placeholder="e.g. a slower pace, focus on relaxation, parking instructions">
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="message">Message <span class="text-muted-soft">(optional)</span></label>
                            <textarea class="form-control" id="message" name="message" rows="4" maxlength="2000" aria-describedby="message-help"></textarea>
                            <div class="form-text" id="message-help">Anything you’d like me to know. Please don’t include detailed medical information here — if you have health concerns, we can talk privately, and do check with your healthcare provider first.</div>
                        </div>
                        <div class="hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
                    </div>
                </fieldset>

                <!-- Step 6: review -->
                <fieldset class="booking-step" data-step="6" hidden>
                    <legend class="booking-step__title" tabindex="-1">Review your request</legend>
                    <dl class="review-list" data-review></dl>
                    <div class="policy-box">
                        <h3 class="h6">Booking policy</h3><p><?= ph(setting('policy_booking_summary')) ?> <a href="/booking-policy" target="_blank">Full policy</a></p>
                        <h3 class="h6">Cancellation policy</h3><p><?= ph(setting('policy_cancellation_summary')) ?> <a href="/cancellation-policy" target="_blank">Full policy</a></p>
                        <h3 class="h6">Wellness disclaimer</h3><p class="mb-0"><?= e(setting('policy_wellness_disclaimer')) ?></p>
                    </div>
                    <div class="form-check mt-3">
                        <input class="form-check-input" type="checkbox" id="accept_policies" name="accept_policies" value="1" required>
                        <label class="form-check-label" for="accept_policies">I have read and accept the booking and cancellation policies and the wellness disclaimer, and I consent to my information being used to arrange this session (see the <a href="/privacy-policy" target="_blank">privacy policy</a>).</label>
                    </div>
                    <div class="notice-card mt-3"><?= icon('info') ?><p class="mb-0"><strong>This is a request.</strong> Your appointment is confirmed only when you receive a confirmation email.</p></div>
                </fieldset>

                <div class="booking-nav" data-nav>
                    <button type="button" class="btn btn-outline-primary btn-pill" data-back hidden><?= icon('arrow-left') ?> Back</button>
                    <button type="button" class="btn btn-primary btn-pill ms-auto" data-next disabled>Continue <?= icon('arrow-right') ?></button>
                    <button type="submit" class="btn btn-primary btn-pill ms-auto" data-submit hidden>Send booking request</button>
                </div>
            </form>

            <!-- Success -->
            <div class="booking-success" data-success hidden tabindex="-1">
                <span class="booking-success__icon"><?= icon('check-circle') ?></span>
                <h2 class="display-title h2">Request received</h2>
                <p class="lead" data-success-message></p>
                <p>Your reference number is <strong class="booking-ref" data-success-ref></strong>. A copy has been sent to <strong data-success-email></strong>.</p>
                <p class="small text-muted-soft">Didn’t get the email? Check your spam folder, or <a href="/contact">contact me</a> with your reference number.</p>
                <div class="d-flex flex-wrap gap-2 justify-content-center mt-3">
                    <a class="btn btn-outline-primary btn-pill" data-success-manage href="#">View or manage this request</a>
                    <a class="btn btn-primary btn-pill" href="/">Back to home</a>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>
