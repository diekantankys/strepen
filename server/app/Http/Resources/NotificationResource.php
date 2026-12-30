<?php

namespace App\Http\Resources;

use App\Models\Post;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Notifications\DatabaseNotification;

/**
 * @mixin DatabaseNotification
 */
class NotificationResource extends JsonResource
{
    public function toArray($request)
    {
        $type = 'unknown';
        if ($this->type == 'App\Notifications\NewDeposit') {
            $type = 'new_deposit';
        }
        if ($this->type == 'App\Notifications\NewPost') {
            $type = 'new_post';
        }
        if ($this->type == 'App\Notifications\LowBalance') {
            $type = 'low_balance';
        }
        if ($this->type == 'App\Notifications\NewTransaction') {
            $type = 'new_transaction';
        }

        $data = [
            'id' => $this->id,
            'type' => $type,
            'data' => $this->data,
            'read_at' => $this->read_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->when($request->user()->manager, $this->updated_at),
        ];
        if ($this->notifiable_type == 'App\Models\User') {
            $data['user'] = new UserResource($this->notifiable);
        }
        if ($this->type == 'App\Notifications\NewPost') {
            $data['post'] = new PostResource(Post::withTrashed()->find($this->data['post_id']));
        }

        return $data;
    }
}
