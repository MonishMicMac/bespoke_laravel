<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\Login;
use App\Models\Product;
use App\Models\CustomerReview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
class ReviewContoller extends Controller
{
    
    public function storeReview(Request $request)
    {
        // Custom validation rules
        $validator = Validator::make($request->all(), [
            'product_id' => 'required|exists:products,id',  // Validate that sale_id exists in sale_orders table
            'user_id' => 'required|exists:user_login,id',        // Validate that user_id exists in users table
            'rating' => 'required|numeric|min:1|max:5',     // Ensure rating is between 1 and 5
            'comments' => 'nullable|string',                 // Optional text comment field
            'images' => 'nullable',                          // Images can be null
        ]);
        
        // Check if the validation failed
        if ($validator->fails()) {
            return response()->json(['status' => 'false', 'message' => 'Validation failed', 'errors' => $validator->errors()]);
        }
        
         
        // Check if the sale_id exists in the sale_order table
        $saleExists = Product::where('id', $request->product_id)->exists();
        if (!$saleExists) {
            return response()->json(['status' => 'false', 'message' => 'Invalid product ID']);
        }
        
        // Create the customer review record
        $review = new CustomerReview();
        $review->user_id = $request->user_id;
        $review->product_id = $request->product_id;
        $review->rating = $request->rating;
        $review->comments = $request->comments;
        $review->review_date = now();  // Current date and time
        $review->save();
        
        // Handle base64 image uploads if images are provided
        if ($request->has('images')) {
            // Ensure images is either an array or a string
            $images = is_array($request->images) ? $request->images : [$request->images];
    
            // Count the number of images
            $imageCount = count($images);
    
            // Optional: You can log or return this count to confirm
            // Log::info("Number of images uploaded: " . $imageCount);
    
            foreach ($images as $base64Image) {
                // Validate each base64 image string
                $imageValidator = Validator::make(
                    ['image' => $base64Image],
                    ['image' => 'required|string|regex:/^data:image\/(\w+);base64,/',]
                );
    
                if ($imageValidator->fails()) {
                    return response()->json(['status' => 'false', 'message' => 'Invalid image data', 'errors' => $imageValidator->errors()]);
                }
    
                // Decode the base64 image string
                list($type, $data) = explode(';', $base64Image); 
                list(, $data) = explode(',', $data);
                $decodedImage = base64_decode($data);
    
                // Create a unique file name and save the image
                $imageName = uniqid('review_image_', true) . '.png';  // You can change the extension as per the image type
                $imagePath = 'reviews/images/' . $imageName;
    
                // Store the image in the 'public' disk
                Storage::disk('public')->put($imagePath, $decodedImage);
    
                // Store the image path in the review_images table
                $review->reviewImages()->create([
                    'image_path' => $imagePath
                ]);
            }
    
            // Return the number of images processed
            return response()->json(['status' => 'true', 'message' => 'Review stored successfully']);
        }
    
        return response()->json(['status' => 'true', 'message' => 'Review stored successfully']);
    }
    
    
    
}
