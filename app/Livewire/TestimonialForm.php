<?php

namespace App\Livewire;

use Livewire\Component;
use Illuminate\Support\Facades\RateLimiter;
use App\Models\Testimonial;
use Illuminate\Support\Str;
use Livewire\WithFileUploads;

class TestimonialForm extends Component
{
        use WithFileUploads;

    // Form fields as individual properties
    public $name;
    public $email;
    public $content;
    public $photo;
    public $rating = 0; // Initialize to 0

    // Other properties
    public $testimonials;
    public $successMessage = null;

    protected $rules = [
        'name' => 'required|string|min:2|max:100',
        'email' => 'required|email|max:255',
        'content' => 'required|string|min:10|max:2000',
        'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:1024',
        'rating' => 'required|integer|min:1|max:5',
    ];

    protected $messages = [
        'rating.required' => 'Please select a rating.',
        'rating.min' => 'Please select at least 1 star.',
        'rating.max' => 'Please select at most 5 stars.',
    ];


    public function setRating($value)
    {
        $this->rating = $value;
    }

    public function create()
    {
        // Public form: limit submissions per visitor.
        $key = 'testimonial|' . request()->ip();
        if (RateLimiter::tooManyAttempts($key, 3)) {
            $this->addError('content', 'Too many submissions. Please try again in a little while.');
            return;
        }
        RateLimiter::hit($key, 3600);

        $validated = $this->validate();

        // Handle photo upload. The extension is taken from the real file type, never from the
        // client-supplied name (a PNG named "x.php" must not be stored as .php).
        if ($this->photo) {
            $filename = Str::random(40) . '.' . $this->photo->extension();
            $validated['photo'] = $this->photo->storeAs('testimonials', $filename, 'public');
        }

        $validated['name'] = strip_tags($validated['name']);
        $validated['content'] = strip_tags($validated['content']);

        Testimonial::create($validated);

        $this->successMessage = 'Thank you for your testimonial!';

        // Reset form
        $this->reset(['name', 'email', 'content', 'photo', 'rating']);

        $this->loadTestimonials();
    }

    public function render()
    {
        return view('livewire.testimonial-form');
    }
}
