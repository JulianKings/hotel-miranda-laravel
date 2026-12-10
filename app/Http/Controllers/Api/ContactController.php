<?php

namespace App\Http\Controllers\Api;

use App\Models\Contact;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * /api/contact: the messages sent through the site's contact form, which staff answer or archive.
 */
class ContactController extends ApiController
{
    public function index(): JsonResponse
    {
        return response()->json(Contact::orderBy('id')->get()->map(fn (Contact $contact) => self::contact($contact)));
    }

    public function show(string $id): JsonResponse
    {
        if (($id = $this->idFrom($id)) === null) {
            return $this->invalidId();
        }

        $contact = Contact::find($id);

        return $contact ? response()->json(self::contact($contact)) : $this->invalid('Contact');
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request, $this->rules());
        if ($data instanceof JsonResponse) {
            return $data;
        }

        return response()->json(self::contact($this->save(new Contact, $data)), 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        if (($id = $this->idFrom($id)) === null) {
            return $this->invalidId();
        }

        $contact = Contact::find($id);
        if ($contact === null) {
            return $this->invalid('Contact');
        }

        $data = $this->validated($request, $this->rules());
        if ($data instanceof JsonResponse) {
            return $data;
        }

        return response()->json(self::contact($this->save($contact, $data)), 201);
    }

    public function destroy(string $id): JsonResponse
    {
        if (($id = $this->idFrom($id)) === null) {
            return $this->invalidId();
        }

        $contact = Contact::find($id);
        if ($contact === null) {
            return $this->invalid('Contact');
        }

        $contact->delete();

        return response()->json(['_id' => (string) $id], 201);
    }

    private function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'max:100'],
            'customer_mail' => ['required', 'email', 'max:100'],
            'customer_phone' => ['required', 'string', 'max:30'],
            'date' => ['required', 'date'],
            'status' => ['required', Rule::in(['active', 'archived'])],
            'subject' => ['required', 'string', 'max:500'],
            'comment' => ['required', 'string', 'max:5000'],
        ];
    }

    private function save(Contact $contact, array $data): Contact
    {
        foreach (['customer_name', 'customer_mail', 'customer_phone', 'status', 'subject', 'comment'] as $field) {
            $contact->{$field} = $data[$field];
        }
        $contact->date = self::toAppTime($data['date']);
        $contact->save();

        return $contact;
    }
}
